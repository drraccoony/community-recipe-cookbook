<x-mail::message>
Hi {{ $artwork->artist_name }},

The MNFurs Community Cookbook team reviewed **{{ $artwork->title }}** and asked for a few changes before it can go in the book:

<x-mail::panel>
{{ $artwork->review_note }}
</x-mail::panel>

Your artwork is editable again. Open it with the link below, make the changes, and submit it again.

<x-mail::button :url="$editUrl">
Edit your artwork
</x-mail::button>

You'll be asked to log in with your mnfurs.org account.

Minnesota Furs Cookbook Team
</x-mail::message>
