<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Book details
    |--------------------------------------------------------------------------
    |
    | Used on the cover, in PDF metadata and in the EPUB package. The EPUB
    | identifier should stay the same across editions of the same book so
    | e-readers recognise updates; change it for a new book.
    |
    */

    'title' => env('COOKBOOK_TITLE', 'MNFurs Community Cookbook'),

    'subtitle' => env('COOKBOOK_SUBTITLE', 'Recipes from the Minnesota Furs community'),

    'publisher' => 'Minnesota Furs',

    'epub_identifier' => env('COOKBOOK_EPUB_IDENTIFIER', 'urn:uuid:40ceba5e-df79-42fa-a499-9776bff62a8c'),

    /*
    |--------------------------------------------------------------------------
    | Display timezone
    |--------------------------------------------------------------------------
    |
    | Times are always stored in UTC. They are shown, and entered on the admin
    | settings screen, in this timezone. America/Chicago is Central Time and
    | switches between CST and CDT automatically.
    |
    */

    'display_timezone' => env('COOKBOOK_DISPLAY_TIMEZONE', 'America/Chicago'),

    /*
    |--------------------------------------------------------------------------
    | Print layout
    |--------------------------------------------------------------------------
    |
    | Page size passed to mPDF, e.g. "Letter" (8.5 x 11 in), "A4", or a
    | [width, height] array in millimetres such as [178, 254] for 7 x 10 in.
    |
    */

    'page_format' => env('COOKBOOK_PAGE_FORMAT', 'Letter'),

];
