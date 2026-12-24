<?php

namespace App\Models\Concerns;

use App\Enums\SubmissionStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Shared lifecycle for community submissions: an owner, an unguessable token for its URL,
 * drafting and submitting with publishing consent, and the cookbook team's review.
 */
trait HasSubmissionReview
{
    /**
     * Give every new submission an unguessable token for its URL.
     */
    protected static function bootHasSubmissionReview(): void
    {
        static::creating(function (self $submission): void {
            $submission->edit_token ??= Str::random(48);
        });
    }

    /**
     * The member who created the submission. Empty for submissions made before log in was required.
     *
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    /**
     * Give a submission without an owner to the user. Does nothing if it already has one.
     */
    public function claimFor(User $user): void
    {
        if ($this->user_id !== null) {
            return;
        }

        static::query()->whereKey($this->getKey())->whereNull('user_id')->toBase()->update(['user_id' => $user->id]);

        $this->refresh();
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
