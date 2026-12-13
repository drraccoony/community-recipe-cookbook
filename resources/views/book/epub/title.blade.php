<x-book.epub-layout :title="config('cookbook.title')">
    <section epub:type="titlepage" class="titlepage">
        <img src="images/mnfurs-logo.svg" alt="Minnesota Furs logo" class="logo"/>
        <h1>{{ config('cookbook.title') }}</h1>
        <p class="subtitle">{{ config('cookbook.subtitle') }}</p>
        <p class="publisher">{{ config('cookbook.publisher') }} · {{ now()->year }}</p>
    </section>
</x-book.epub-layout>
