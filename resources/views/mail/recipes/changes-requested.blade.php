<x-mail::message>
Hi {{ $recipe->submitter_name }},

The MNFurs Community Cookbook team reviewed **{{ $recipe->name }}** and asked for a few changes before it can go in the book:

<x-mail::panel>
{{ $recipe->review_note }}
</x-mail::panel>

Your recipe is editable again. Open it with the link below, make the changes, and submit it again.

<x-mail::button :url="$editUrl">
Edit your recipe
</x-mail::button>

This link is private to you. Anyone who has it can edit the recipe.

Minnesota Furs Cookbook Team
</x-mail::message>
