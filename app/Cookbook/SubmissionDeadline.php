<?php

namespace App\Cookbook;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;

/**
 * The optional cutoff after which new recipes can no longer be submitted.
 * Stored in UTC; shown to people in the cookbook's display timezone.
 */
class SubmissionDeadline
{
    public const SETTING_KEY = 'submissions_cutoff_at';

    public function cutoff(): ?CarbonInterface
    {
        $value = Setting::valueOf(self::SETTING_KEY);

        return $value ? Date::parse($value)->utc() : null;
    }

    public function hasPassed(): bool
    {
        $cutoff = $this->cutoff();

        return $cutoff !== null && now()->greaterThanOrEqualTo($cutoff);
    }

    public function set(?CarbonInterface $cutoff): void
    {
        Setting::store(self::SETTING_KEY, $cutoff?->copy()->utc()->toIso8601ZuluString());
    }
}
