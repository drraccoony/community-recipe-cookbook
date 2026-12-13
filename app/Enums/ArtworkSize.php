<?php

namespace App\Enums;

/**
 * Print sizes for artwork on the cookbook's 8.5 × 11 in pages. Files are
 * supplied at the trim size plus bleed on every side, at print resolution.
 */
enum ArtworkSize: string
{
    case HalfPage = 'half_page';
    case QuarterPage = 'quarter_page';

    public const BLEED_INCHES = 0.125;

    public const SAFE_MARGIN_INCHES = 0.25;

    public const PRINT_DPI = 300;

    /**
     * How far a file's proportions may drift from the canvas before it's refused.
     */
    private const ASPECT_RATIO_TOLERANCE = 0.02;

    public function label(): string
    {
        return match ($this) {
            self::HalfPage => 'Half page',
            self::QuarterPage => 'Quarter page',
        };
    }

    public function trimWidthInches(): float
    {
        return match ($this) {
            self::HalfPage => 8.5,
            self::QuarterPage => 4.25,
        };
    }

    public function trimHeightInches(): float
    {
        return 5.5;
    }

    public function canvasWidthInches(): float
    {
        return $this->trimWidthInches() + 2 * self::BLEED_INCHES;
    }

    public function canvasHeightInches(): float
    {
        return $this->trimHeightInches() + 2 * self::BLEED_INCHES;
    }

    public function requiredWidthPixels(): int
    {
        return (int) round($this->canvasWidthInches() * self::PRINT_DPI);
    }

    public function requiredHeightPixels(): int
    {
        return (int) round($this->canvasHeightInches() * self::PRINT_DPI);
    }

    /**
     * Whether an image of these pixel dimensions prints sharply at this size: at least
     * print resolution, and in the canvas's proportions so nothing gets cropped.
     */
    public function fits(int $widthPixels, int $heightPixels): bool
    {
        if ($widthPixels < $this->requiredWidthPixels() || $heightPixels < $this->requiredHeightPixels()) {
            return false;
        }

        $canvasRatio = $this->canvasWidthInches() / $this->canvasHeightInches();

        return abs(($widthPixels / $heightPixels) / $canvasRatio - 1) <= self::ASPECT_RATIO_TOLERANCE;
    }

    /**
     * For example "8.5 × 5.5 in".
     */
    public function trimDescription(): string
    {
        return self::inches($this->trimWidthInches()).' × '.self::inches($this->trimHeightInches()).' in';
    }

    /**
     * For example "8.75 × 5.75 in".
     */
    public function canvasDescription(): string
    {
        return self::inches($this->canvasWidthInches()).' × '.self::inches($this->canvasHeightInches()).' in';
    }

    /**
     * For example "2625 × 1725 px".
     */
    public function pixelDescription(): string
    {
        return $this->requiredWidthPixels().' × '.$this->requiredHeightPixels().' px';
    }

    private static function inches(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
