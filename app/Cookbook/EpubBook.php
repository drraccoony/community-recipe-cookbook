<?php

namespace App\Cookbook;

use App\Models\Recipe;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * Builds the e-book edition as an EPUB 3 file. Kindle, Apple Books, Kobo and
 * Google Play Books all accept EPUB, so no separate MOBI file is produced.
 */
class EpubBook
{
    private const XML_DECLARATION = '<?xml version="1.0" encoding="UTF-8"?>'."\n";

    private const IMAGE_MEDIA_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public function __construct(private CookbookContents $contents, private FrontMatter $frontMatter) {}

    /**
     * Build the EPUB and return the path to a temporary file. The caller deletes it.
     */
    public function build(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cookbook-epub-');

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the EPUB file.');
        }

        // The mimetype entry must come first and be stored uncompressed.
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);

        $zip->addFromString('META-INF/container.xml', self::XML_DECLARATION.view('book.epub.container')->render());
        $zip->addFromString('EPUB/css/book.css', view('book.epub.styles')->render());
        $zip->addFile(public_path('images/mnfurs-logo.svg'), 'EPUB/images/mnfurs-logo.svg');

        $chapters = $this->contents->chapters()->values()->map(fn (array $chapter, int $index): array => [
            ...$chapter,
            'file' => 'chapter-'.($index + 1).'.xhtml',
        ]);

        $images = $this->addRecipeImages($zip, $chapters);

        $zip->addFromString('EPUB/title.xhtml', $this->xhtml('book.epub.title', [
            'recipeCount' => $this->contents->recipeCount(),
        ]));

        $zip->addFromString('EPUB/copyright.xhtml', $this->xhtml('book.epub.copyright', ['frontMatter' => $this->frontMatter]));

        $frontPages = $this->frontPages();
        foreach ($frontPages as $page) {
            $zip->addFromString('EPUB/'.$page['file'], $this->xhtml('book.epub.front-page', [
                'page' => $page,
                'frontMatter' => $this->frontMatter,
            ]));
        }

        foreach ($chapters as $chapter) {
            $zip->addFromString('EPUB/'.$chapter['file'], $this->xhtml('book.epub.chapter', [
                'chapter' => $chapter,
                'images' => $images,
            ]));
        }

        $zip->addFromString('EPUB/contributors.xhtml', $this->xhtml('book.epub.contributors', [
            'contributors' => $this->contents->contributors(),
        ]));
        $zip->addFromString('EPUB/nav.xhtml', $this->xhtml('book.epub.nav', ['chapters' => $chapters, 'frontPages' => $frontPages]));
        $zip->addFromString('EPUB/package.opf', self::XML_DECLARATION.view('book.epub.package', [
            'chapters' => $chapters,
            'frontPages' => $frontPages,
            'images' => $images,
            'modified' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
        ])->render());

        $zip->close();

        return $path;
    }

    /**
     * The optional welcome and about pages that have been written.
     *
     * @return list<array{id: string, file: string, title: string, field: string, signature: bool}>
     */
    private function frontPages(): array
    {
        $pages = [];

        if ($this->frontMatter->hasWelcomeLetter()) {
            $pages[] = ['id' => 'welcome', 'file' => 'welcome.xhtml', 'title' => 'Welcome', 'field' => 'welcome_letter', 'signature' => true];
        }

        if ($this->frontMatter->hasAboutPage()) {
            $pages[] = ['id' => 'about', 'file' => 'about.xhtml', 'title' => 'About Minnesota Furs', 'field' => 'about', 'signature' => false];
        }

        return $pages;
    }

    /**
     * Copy each recipe photo into the package.
     *
     * @param  Collection<int, array{recipes: Collection<int, Recipe>}>  $chapters
     * @return array<int, array{href: string, media_type: string}> keyed by recipe id
     */
    private function addRecipeImages(ZipArchive $zip, Collection $chapters): array
    {
        $images = [];

        foreach ($chapters->pluck('recipes')->flatten() as $recipe) {
            $sourcePath = $this->contents->imagePath($recipe);
            $extension = strtolower(pathinfo((string) $recipe->image_path, PATHINFO_EXTENSION));

            if (! $sourcePath || ! isset(self::IMAGE_MEDIA_TYPES[$extension])) {
                continue;
            }

            $href = 'images/recipe-'.$recipe->id.'.'.$extension;
            $zip->addFile($sourcePath, 'EPUB/'.$href);
            $images[$recipe->id] = ['href' => $href, 'media_type' => self::IMAGE_MEDIA_TYPES[$extension]];
        }

        return $images;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function xhtml(string $view, array $data): string
    {
        return self::XML_DECLARATION.view($view, $data)->render();
    }
}
