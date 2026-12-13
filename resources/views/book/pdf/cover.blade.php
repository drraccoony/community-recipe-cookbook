<htmlpagefooter name="bookFooter">
    <table width="100%"><tr>
        <td class="footer-title">{{ config('cookbook.title') }}</td>
        <td class="footer-page">{PAGENO}</td>
    </tr></table>
</htmlpagefooter>

<div class="cover-page">&nbsp;</div>
<div class="cover-frame">&nbsp;</div>
<div class="cover-logo"><img src="{{ public_path('images/cover-logo.png') }}" alt=""></div>
<div class="cover-title">{{ config('cookbook.title') }}</div>
<div class="cover-rule">&nbsp;</div>
<div class="cover-subtitle">{{ config('cookbook.subtitle') }}</div>
<div class="cover-publisher">{{ config('cookbook.publisher') }} &nbsp;&middot;&nbsp; {{ now()->inDisplayTimezone()->year }}</div>
