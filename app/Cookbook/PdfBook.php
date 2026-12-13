<?php

namespace App\Cookbook;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\HTMLParserMode;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Typesets the print edition of the cookbook as a PDF with mPDF.
 */
class PdfBook
{
    public function __construct(private CookbookContents $contents, private FrontMatter $frontMatter) {}

    /**
     * Render the whole book and return the PDF bytes.
     */
    public function render(): string
    {
        $mpdf = $this->makeMpdf();

        $mpdf->SetTitle(config('cookbook.title'));
        $mpdf->SetAuthor(config('cookbook.publisher'));
        $mpdf->SetCreator(config('cookbook.publisher'));

        $mpdf->WriteHTML(view('book.pdf.styles')->render(), HTMLParserMode::HEADER_CSS);
        $mpdf->WriteHTML(view('book.pdf.cover')->render());
        $mpdf->WriteHTML(view('book.pdf.copyright', ['frontMatter' => $this->frontMatter])->render());

        $mpdf->TOCpagebreakByArray([
            'links' => 1,
            'pagesel' => 'main',
            'toc-pagesel' => 'main',
            'toc-preHTML' => '<h1 class="toc-title">Contents</h1>',
            'toc-bookmarkText' => 'Contents',
            'toc-odd-footer-name' => 'html_bookFooter',
            'toc-odd-footer-value' => 1,
            'odd-footer-name' => 'html_bookFooter',
            'odd-footer-value' => 1,
        ]);

        // The TOC page break leaves us on a fresh page; every later section needs its own.
        $startsNewPage = false;
        $recipesWithPhotos = 0;

        foreach (['welcome' => $this->frontMatter->hasWelcomeLetter(), 'about' => $this->frontMatter->hasAboutPage()] as $page => $isIncluded) {
            if ($isIncluded) {
                $mpdf->WriteHTML(view('book.pdf.'.$page, [
                    'frontMatter' => $this->frontMatter,
                    'startsNewPage' => $startsNewPage,
                ])->render());
                $startsNewPage = true;
            }
        }

        foreach ($this->contents->chapters() as $chapter) {
            $mpdf->WriteHTML(view('book.pdf.chapter', [
                'chapter' => $chapter,
                'startsNewPage' => $startsNewPage,
            ])->render());
            $startsNewPage = true;

            foreach ($chapter['recipes'] as $recipe) {
                $imagePath = $this->contents->imagePath($recipe);

                $mpdf->WriteHTML(view('book.pdf.recipe', [
                    'recipe' => $recipe,
                    'imagePath' => $imagePath,
                    'photoOnLeft' => $imagePath !== null && $recipesWithPhotos++ % 2 === 0,
                    'photoWidthMm' => (int) floor($mpdf->pgwidth * 0.46),
                    'ingredientsWidthMm' => (int) floor($mpdf->pgwidth * 0.49),
                ])->render());
            }
        }

        $mpdf->WriteHTML(view('book.pdf.back', [
            'contributors' => $this->contents->contributors(),
            'startsNewPage' => $startsNewPage,
        ])->render());

        return $this->withoutLinkBorders($mpdf->Output('', Destination::STRING_RETURN));
    }

    /**
     * mPDF writes "/Border [0 0 0]" after the closing ">>" of internal link annotations,
     * so viewers ignore it and draw a box around every table-of-contents link. Moving it
     * inside the dictionary fixes that; both strings are the same length, so the PDF's
     * cross-reference byte offsets stay valid.
     */
    private function withoutLinkBorders(string $pdf): string
    {
        return str_replace(">>\n /Border [0 0 0]", " /Border [0 0 0]>>\n", $pdf);
    }

    private function makeMpdf(): Mpdf
    {
        $defaultFontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $defaultFontData = (new FontVariables)->getDefaults()['fontdata'];

        return new Mpdf([
            'mode' => 'utf-8',
            'format' => config('cookbook.page_format'),
            'margin_left' => 20,
            'margin_right' => 20,
            'margin_top' => 20,
            'margin_bottom' => 24,
            'margin_footer' => 10,
            'tempDir' => storage_path('framework/cache/mpdf'),
            'fontDir' => [...$defaultFontDirs, resource_path('fonts')],
            'fontdata' => $defaultFontData + [
                'atkinson' => [
                    'R' => 'AtkinsonHyperlegible-Regular.ttf',
                    'B' => 'AtkinsonHyperlegible-Bold.ttf',
                    'I' => 'AtkinsonHyperlegible-Italic.ttf',
                    'BI' => 'AtkinsonHyperlegible-BoldItalic.ttf',
                ],
                'bitter' => [
                    'R' => 'Bitter-Medium.ttf',
                    'B' => 'Bitter-ExtraBold.ttf',
                ],
            ],
            'default_font' => 'atkinson',
            'shrink_tables_to_fit' => 1,
            'img_dpi' => 300,
        ]);
    }
}
