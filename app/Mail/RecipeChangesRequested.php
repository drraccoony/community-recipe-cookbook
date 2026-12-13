<?php

namespace App\Mail;

use App\Models\Recipe;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells a submitter the cookbook team wants changes, with a link back to their recipe.
 */
class RecipeChangesRequested extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Recipe $recipe) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Changes requested for your cookbook recipe: '.$this->recipe->name,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'mail.recipes.changes-requested',
            with: [
                'editUrl' => route('recipes.edit', $this->recipe),
            ],
        );
    }
}
