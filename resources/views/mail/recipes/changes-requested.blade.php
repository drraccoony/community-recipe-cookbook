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

You'll be asked to log in with your mnfurs.org account.

Minnesota Furs Cookbook Team
</x-mail::message>
