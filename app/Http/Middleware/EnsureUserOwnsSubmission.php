<?php

namespace App\Http\Middleware;

use App\Models\Artwork;
use App\Models\Recipe;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits a submission to the member who created it. A submission from before log in
 * was required has no owner, so it goes to the first member who opens its private link.
 */
class EnsureUserOwnsSubmission
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $submission = $request->route('recipe') ?? $request->route('artwork');

        if ($submission instanceof Recipe || $submission instanceof Artwork) {
            $submission->claimFor($request->user());

            abort_unless($submission->isOwnedBy($request->user()), 403);
        }

        return $next($request);
    }
}
