<?php

namespace App\Cookbook;

use App\Models\Artwork;
use App\Models\Recipe;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Reads the encrypted cookies that remembered a browser's submissions before
 * log in was required, so members can keep what they had already started.
 */
class SubmissionBookmarks
{
    public const RECIPES_COOKIE = 'my_recipes';

    public const ARTWORK_COOKIE = 'my_artwork';

    public function __construct(private Request $request) {}

    /**
     * Give the user every bookmarked submission that has no owner yet.
     */
    public function claimFor(User $user): void
    {
        foreach ([self::RECIPES_COOKIE => Recipe::class, self::ARTWORK_COOKIE => Artwork::class] as $cookie => $model) {
            $tokens = $this->tokens($cookie);

            if ($tokens !== []) {
                $model::query()
                    ->whereIn('edit_token', $tokens)
                    ->whereNull('user_id')
                    ->toBase()
                    ->update(['user_id' => $user->id]);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function tokens(string $cookie): array
    {
        $tokens = json_decode((string) $this->request->cookie($cookie), true);

        return is_array($tokens) ? array_values(array_filter($tokens, 'is_string')) : [];
    }
}
