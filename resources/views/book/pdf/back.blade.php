@if ($startsNewPage)
    <pagebreak />
@endif
<tocentry content="Contributors" level="0" />
<bookmark content="Contributors" level="0" />
<h1 class="back-heading">Contributors</h1>
@if ($contributors->isEmpty())
    <p>No recipes have been approved yet.</p>
@else
    <p class="contributors">Thank you to everyone who shared a recipe: {{ $contributors->join(', ', ' and ') }}.</p>
@endif

