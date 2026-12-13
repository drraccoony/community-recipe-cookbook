<?php

use App\Cookbook\CookbookContents;
use App\Cookbook\FrontMatter;
use App\Enums\Course;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->admin()->create();
});

test('the book contains only approved recipes, grouped by course and sorted by name', function () {
    Recipe::factory()->approved()->create(['name' => 'Zucchini Bread', 'course' => Course::Breakfast]);
    Recipe::factory()->approved()->create(['name' => 'apple pancakes', 'course' => Course::Breakfast]);
    Recipe::factory()->approved()->create(['name' => 'Hotdish', 'course' => Course::Main]);
    Recipe::factory()->submitted()->create(['name' => 'Still In Review', 'course' => Course::Main]);
    Recipe::factory()->create(['name' => 'Just A Draft', 'course' => Course::Dessert]);

    $chapters = app(CookbookContents::class)->chapters();

    expect($chapters->pluck('title')->all())->toBe(['Breakfast', 'Mains'])
        ->and($chapters[0]['recipes']->pluck('name')->all())->toBe(['apple pancakes', 'Zucchini Bread'])
        ->and($chapters[1]['recipes']->pluck('name')->all())->toBe(['Hotdish']);
});

test('the print PDF can be previewed inline and downloaded', function () {
    Recipe::factory()->approved()->create([
        'image_path' => UploadedFile::fake()->image('dish.jpg', 800, 600)->store('recipes', 'public'),
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.book.pdf'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="mnfurs-community-cookbook.pdf"');

    $download = $this->actingAs($this->admin)->get(route('admin.book.pdf', ['download' => 1]));

    $download->assertHeader('Content-Disposition', 'attachment; filename="mnfurs-community-cookbook.pdf"');
    expect($download->getContent())->toStartWith('%PDF-')
        ->not->toContain(">>\n /Border [0 0 0]");
});

test('the EPUB is a valid package with approved recipes and their photos', function () {
    $approved = Recipe::factory()->approved()->create([
        'name' => 'Lefse & Butter',
        'course' => Course::Side,
        'image_path' => UploadedFile::fake()->image('lefse.png')->store('recipes', 'public'),
    ]);
    Recipe::factory()->submitted()->create(['name' => 'Not Yet Approved', 'course' => Course::Side]);

    $response = $this->actingAs($this->admin)->get(route('admin.book.epub'));

    $response->assertOk()->assertDownload('mnfurs-community-cookbook.epub');

    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());

    expect($zip->getNameIndex(0))->toBe('mimetype')
        ->and($zip->statIndex(0)['comp_method'])->toBe(ZipArchive::CM_STORE)
        ->and($zip->getFromName('mimetype'))->toBe('application/epub+zip')
        ->and($zip->locateName('EPUB/images/recipe-'.$approved->id.'.png'))->not->toBeFalse();

    foreach (['EPUB/package.opf', 'EPUB/nav.xhtml', 'EPUB/title.xhtml', 'EPUB/chapter-1.xhtml', 'EPUB/contributors.xhtml'] as $file) {
        $document = new DOMDocument;
        expect($document->loadXML($zip->getFromName($file)))->toBeTrue("{$file} is not well-formed XML");
    }

    $chapter = $zip->getFromName('EPUB/chapter-1.xhtml');
    expect($chapter)->toContain('Lefse &amp; Butter')
        ->not->toContain('Not Yet Approved');

    $zip->close();
});

test('the book preview page summarises chapters and flags recipes without photos', function () {
    Recipe::factory()->approved()->create(['name' => 'Photo-less Pie', 'course' => Course::Dessert]);

    $this->actingAs($this->admin)
        ->get(route('admin.book.show'))
        ->assertOk()
        ->assertSee('Desserts')
        ->assertSee('Photo-less Pie')
        ->assertSee(route('admin.book.pdf'));
});

test('the EPUB includes the copyright page, and the welcome and about pages once written', function () {
    Recipe::factory()->approved()->create(['course' => Course::Main]);

    $openEpub = function () {
        $zip = new ZipArchive;
        $zip->open($this->actingAs($this->admin)->get(route('admin.book.epub'))->baseResponse->getFile()->getPathname());

        return $zip;
    };

    $zip = $openEpub();
    expect($zip->getFromName('EPUB/copyright.xhtml'))->toContain('First edition')->toContain('Disclaimer')
        ->and($zip->locateName('EPUB/welcome.xhtml'))->toBeFalse()
        ->and($zip->locateName('EPUB/about.xhtml'))->toBeFalse();
    $zip->close();

    app(FrontMatter::class)->save([
        'isbn' => '978-1-23456-789-7',
        'welcome_letter' => 'Welcome & enjoy!',
        'about' => 'Proceeds fund our events.',
    ]);

    $zip = $openEpub();
    expect($zip->getFromName('EPUB/copyright.xhtml'))->toContain('ISBN 978-1-23456-789-7')
        ->and($zip->getFromName('EPUB/welcome.xhtml'))->toContain('Welcome &amp; enjoy!')->toContain('The MNFurs Cookbook Team')
        ->and($zip->getFromName('EPUB/about.xhtml'))->toContain('Proceeds fund our events.')
        ->and($zip->getFromName('EPUB/nav.xhtml'))->toContain('welcome.xhtml')->toContain('about.xhtml');

    foreach (['EPUB/copyright.xhtml', 'EPUB/welcome.xhtml', 'EPUB/about.xhtml', 'EPUB/package.opf'] as $file) {
        expect((new DOMDocument)->loadXML($zip->getFromName($file)))->toBeTrue("{$file} is not well-formed XML");
    }
    $zip->close();
});

test('the PDF renders with the welcome and about pages', function () {
    Recipe::factory()->approved()->create();
    app(FrontMatter::class)->save(['welcome_letter' => 'Welcome!', 'about' => 'About us.']);

    $response = $this->actingAs($this->admin)->get(route('admin.book.pdf'));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF-');
});

test('recipe photos kept in object storage are copied to a local file for the book', function () {
    Storage::disk('public')->put('recipes/remote.jpg', 'jpeg bytes');
    config(['filesystems.disks.public.driver' => 's3']);
    $recipe = Recipe::factory()->approved()->create(['image_path' => 'recipes/remote.jpg']);

    $path = app(CookbookContents::class)->imagePath($recipe);

    expect($path)->toStartWith(storage_path('framework/cache/book-images/'))
        ->and(file_get_contents($path))->toBe('jpeg bytes');

    unlink($path);
});
