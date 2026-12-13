body { font-family: atkinson; font-size: 11pt; line-height: 1.45; color: #2a231b; }
h1, h2, h3 { font-family: bitter; font-weight: bold; color: #2a231b; }
a { color: #005c37; text-decoration: none; }

@page plain { margin: 20mm 20mm 24mm 20mm; margin-footer: 10mm; }
@page main { margin: 20mm 20mm 24mm 20mm; margin-footer: 10mm; footer: html_bookFooter; }
@page cover { margin: 0; margin-footer: 0; background-color: #14402b; }
.cover-page { page: cover; font-size: 1pt; color: #14402b; }
.cover-frame { position: fixed; top: 10mm; left: 10mm; right: 10mm; bottom: 10mm; border: 0.5mm solid #c59d72; }
.cover-logo { position: fixed; top: 40mm; left: 0; right: 0; text-align: center; }
.cover-logo img { width: 80mm; }
.cover-title { position: fixed; top: 140mm; left: 24mm; right: 24mm; text-align: center; font-family: bitter; font-weight: bold; font-size: 42pt; line-height: 1.1; color: #ffffff; }
.cover-rule { position: fixed; top: 196mm; left: 90mm; right: 90mm; height: 1.2mm; background-color: #c59d72; font-size: 1pt; }
.cover-subtitle { position: fixed; top: 203mm; left: 24mm; right: 24mm; text-align: center; font-size: 15pt; color: #f2ebe1; }
.cover-publisher { position: fixed; bottom: 24mm; left: 0; right: 0; text-align: center; font-family: bitter; font-size: 12pt; color: #c59d72; }

.toc-title { font-size: 24pt; margin-bottom: 6mm; color: #005c37; }
div.mpdf_toc { font-family: atkinson; }
div.mpdf_toc_level_0 { margin-top: 4mm; padding-right: 0; }
span.mpdf_toc_t_level_0 { font-family: bitter; font-weight: bold; font-size: 13pt; }
span.mpdf_toc_p_level_0 { font-family: bitter; font-weight: bold; font-size: 13pt; }
div.mpdf_toc_level_1 { padding-left: 6mm; margin-top: 1mm; }
span.mpdf_toc_t_level_1 { font-size: 11pt; font-style: normal; font-weight: normal; }
span.mpdf_toc_p_level_1 { font-size: 11pt; }
a.mpdf_toc_a { color: #2a231b; }

.chapter-opener { padding-top: 70mm; text-align: center; }
.chapter-rule { width: 30mm; height: 1.5mm; background-color: #007848; margin: 0 auto 6mm; }
.chapter-title { font-size: 36pt; color: #005c37; margin: 0; }
.chapter-count { color: #6b5f52; margin-top: 3mm; }

.recipe-title { font-size: 24pt; line-height: 1.15; margin: 0 0 2mm; }
.recipe-meta { color: #6b5f52; font-size: 10.5pt; margin-bottom: 2mm; }
.recipe-meta strong { color: #2a231b; }
.recipe-labels { font-size: 9.5pt; font-weight: bold; color: #005c37; margin-bottom: 3mm; }
.recipe-description { font-style: italic; margin: 3mm 0 4mm; }
.recipe-top { margin: 3mm 0 2mm; }
.recipe-top td { vertical-align: top; }
.cell-heading { font-family: bitter; font-weight: bold; font-size: 14pt; color: #005c37; border-bottom: 0.3mm solid #ddd3c7; padding-bottom: 1mm; margin-bottom: 2mm; }
.cell-ingredient { font-size: 11pt; line-height: 1.35; padding-left: 4mm; text-indent: -4mm; margin-bottom: 1.2mm; }
.section-heading { font-size: 14pt; color: #005c37; border-bottom: 0.3mm solid #ddd3c7; padding-bottom: 1mm; margin: 5mm 0 2mm; }
.ingredients { margin: 0; padding-left: 5mm; }
.ingredients li { margin-bottom: 1mm; }
.steps { margin: 0; padding-left: 7mm; }
.steps li { margin-bottom: 2.5mm; }

.footer-title { font-family: bitter; font-size: 8.5pt; color: #6b5f52; }
.footer-page { font-family: bitter; font-weight: bold; font-size: 9pt; color: #005c37; text-align: right; }

.back-heading { font-size: 20pt; color: #005c37; margin: 0 0 4mm; }
.contributors { font-size: 11pt; }
.copyright-page { padding-top: 90mm; font-size: 9pt; line-height: 1.4; color: #44392b; }
.copyright-page p { margin: 0 0 2.5mm; }
.copyright-heading { font-family: bitter; font-weight: bold; font-size: 9.5pt; color: #2a231b; margin: 5mm 0 1.5mm; }
.front-title { font-size: 26pt; color: #005c37; margin: 0 0 6mm; }
.letter p { margin: 0 0 4mm; }
.signature { font-style: italic; margin-top: 6mm; }
.note { font-size: 10pt; color: #6b5f52; margin-top: 10mm; border-top: 0.3mm solid #ddd3c7; padding-top: 3mm; }
