<?php

namespace App\Mail;

use App\Models\Artwork;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells an artist the cookbook team wants changes, with a link back to their artwork.
 */
class ArtworkChangesRequested extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Artwork $artwork) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Changes requested for your cookbook artwork: '.$this->artwork->title,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.artwork.changes-requested',
            with: [
                'editUrl' => route('artwork.edit', $this->artwork),
            ],
        );
    }
}
