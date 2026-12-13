<?php

namespace App\Models\Concerns;

use App\Enums\SubmissionStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Shared lifecycle for community submissions: a secret edit token for the private link,
 * drafting and submitting with publishing consent, and the cookbook team's review.
 */
trait HasSubmissionReview
{
    /**
     * Give every new submission an unguessable token for its private edit link.
     */
    protected static function bootHasSubmissionReview(): void
    {
        static::creating(function (self $submission): void {
            $submission->edit_token ??= Str::random(48);
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isEditableBySubmitter(): bool
    {
        return $this->status->isEditableBySubmitter();
    }

    /**
     * Record an admin's review decision.
     */
    public function recordReview(SubmissionStatus $status, User $reviewer, ?string $note): void
    {
        $this->status = $status;
        $this->review_note = $note;
        $this->reviewer()->associate($reviewer);
        $this->reviewed_at = now();
        $this->save();
    }

    /**
     * Mark the submission as sent for review, recording the publishing consent.
     */
    public function markAsSubmitted(): void
    {
        $this->status = SubmissionStatus::Submitted;
        $this->submitted_at = now();
        $this->publishing_consent_at = now();
    }
}
