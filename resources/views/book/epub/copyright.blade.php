<x-book.epub-layout title="Copyright">
    <section epub:type="copyright-page" class="copyright">
        <p><strong>{{ config('cookbook.title') }}</strong><br/>{{ config('cookbook.subtitle') }}</p>
        <p>Copyright © {{ now()->inDisplayTimezone()->year }} {{ config('cookbook.publisher') }}. All rights reserved.</p>
        <p>Recipes, photos and artwork remain the property of their contributors and are used with permission.</p>
        <p>No part of this book may be reproduced or distributed in any form without written permission from the publisher, except for brief quotations in reviews.</p>
        <p>Published by {{ config('cookbook.publisher') }}, a 501(c)(3) Minnesota nonprofit. mnfurs.org</p>
        @if ($frontMatter->get('edition') || $frontMatter->get('isbn'))
            <p>
                @if ($frontMatter->get('edition')){{ $frontMatter->get('edition') }}<br/>@endif
                @if ($frontMatter->get('isbn'))ISBN {{ $frontMatter->get('isbn') }}@endif
            </p>
        @endif
        @foreach ($frontMatter->paragraphs('copyright_notes') as $paragraph)
            <p>{!! nl2br(e($paragraph), true) !!}</p>
        @endforeach
        @if ($frontMatter->get('disclaimer'))
            <h2>Disclaimer</h2>
            @foreach ($frontMatter->paragraphs('disclaimer') as $paragraph)
                <p>{!! nl2br(e($paragraph), true) !!}</p>
            @endforeach
        @endif
    </section>
</x-book.epub-layout>
