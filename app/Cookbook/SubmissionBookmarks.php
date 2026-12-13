<?php

namespace App\Cookbook;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Remembers which submissions this browser created, in an encrypted cookie of
 * edit tokens, until contributors have accounts.
 */
class SubmissionBookmarks
{
    public const RECIPES_COOKIE = 'my_recipes';

    public const ARTWORK_COOKIE = 'my_artwork';

    private const MAX_BOOKMARKS = 40;

    public function __construct(private Request $request) {}

    /**
     * @return list<string>
     */
    public function tokens(string $cookie): array
    {
        $tokens = json_decode((string) $this->request->cookie($cookie), true);

        return is_array($tokens) ? array_values(array_filter($tokens, 'is_string')) : [];
    }

    /**
     * Put a token at the front of the list, keeping the newest bookmarks.
     */
    public function add(string $cookie, string $token): void
    {
        $this->queue($cookie, [$token, ...array_diff($this->tokens($cookie), [$token])]);
    }

    public function remove(string $cookie, string $token): void
    {
        $this->queue($cookie, array_diff($this->tokens($cookie), [$token]));
    }

    /**
     * @param  array<int, string>  $tokens
     */
    private function queue(string $cookie, array $tokens): void
    {
        $tokens = array_slice(array_values($tokens), 0, self::MAX_BOOKMARKS);

        Cookie::queue(Cookie::forever($cookie, json_encode($tokens)));
    }
}
