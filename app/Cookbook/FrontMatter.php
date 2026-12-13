<?php

namespace App\Cookbook;

use App\Models\Setting;

/**
 * Editable text for the book's opening pages: the copyright page, the welcome
 * letter and the "About Minnesota Furs" page. Pages left blank are omitted.
 */
class FrontMatter
{
    /**
     * Editable fields, with their defaults before anyone has saved them.
     *
     * @var array<string, string|null>
     */
    public const DEFAULTS = [
        'edition' => 'First edition',
        'isbn' => null,
        'copyright_notes' => null,
        'disclaimer' => "Diet labels in this book were provided by each recipe's contributor and have not been independently verified. If you have a food allergy or dietary restriction, check the packaging of every ingredient you use.\n\nFollow safe food-handling practices and cook meat, poultry, fish and eggs to safe internal temperatures. Minnesota Furs and the contributors are not responsible for any reaction to or outcome of a recipe.",
        'welcome_letter' => null,
        'welcome_signature' => 'The MNFurs Cookbook Team',
        'about' => null,
    ];

    private const SETTING_PREFIX = 'front_matter.';

    public function get(string $field): ?string
    {
        $value = Setting::valueOf(self::SETTING_PREFIX.$field, self::DEFAULTS[$field]);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function save(array $values): void
    {
        foreach (array_keys(self::DEFAULTS) as $field) {
            if (array_key_exists($field, $values)) {
                Setting::store(self::SETTING_PREFIX.$field, $values[$field]);
            }
        }
    }

    /**
     * Split a field into paragraphs on blank lines.
     *
     * @return list<string>
     */
    public function paragraphs(string $field): array
    {
        $text = str_replace("\r\n", "\n", (string) $this->get($field));

        return array_values(array_filter(
            array_map('trim', preg_split('/\n\s*\n/', $text) ?: []),
            fn (string $paragraph): bool => $paragraph !== '',
        ));
    }

    public function hasWelcomeLetter(): bool
    {
        return $this->get('welcome_letter') !== null;
    }

    public function hasAboutPage(): bool
    {
        return $this->get('about') !== null;
    }
}
