<?php

namespace App\Http\Controllers\Admin;

use App\Cookbook\CookbookContents;
use App\Cookbook\EpubBook;
use App\Cookbook\FrontMatter;
use App\Cookbook\PdfBook;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookController extends Controller
{
    private const FILENAME = 'mnfurs-community-cookbook';

    /**
     * Overview of the book with the print PDF embedded for preview.
     */
    public function show(CookbookContents $contents, FrontMatter $frontMatter): View
    {
        $approvedRecipes = $contents->approvedRecipes();

        return view('admin.book.show', [
            'chapters' => $contents->chapters(),
            'recipeCount' => $contents->recipeCount(),
            'contributorCount' => $contents->contributors()->count(),
            'missingFrontPages' => array_keys(array_filter([
                'Welcome letter' => ! $frontMatter->hasWelcomeLetter(),
                'About Minnesota Furs' => ! $frontMatter->hasAboutPage(),
            ])),
            'missingPhotos' => $approvedRecipes->filter(fn ($recipe): bool => $contents->imagePath($recipe) === null)->values(),
        ]);
    }

    /**
     * The print edition. Shown inline for preview unless ?download=1.
     */
    public function pdf(Request $request, PdfBook $book): Response
    {
        set_time_limit(300);

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($book->render(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.self::FILENAME.'.pdf"',
        ]);
    }

    public function epub(EpubBook $book): BinaryFileResponse
    {
        set_time_limit(300);

        return response()
            ->download($book->build(), self::FILENAME.'.epub', ['Content-Type' => 'application/epub+zip'])
            ->deleteFileAfterSend();
    }
}
