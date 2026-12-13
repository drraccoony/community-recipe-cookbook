<?php

namespace App\Http\Controllers\Admin;

use App\Cookbook\FrontMatter;
use App\Cookbook\SubmissionDeadline;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(SubmissionDeadline $deadline, FrontMatter $frontMatter): View
    {
        return view('admin.settings.edit', [
            'cutoff' => $deadline->cutoff(),
            'hasPassed' => $deadline->hasPassed(),
            'frontMatter' => collect(array_keys(FrontMatter::DEFAULTS))
                ->mapWithKeys(fn (string $field): array => [$field => $frontMatter->get($field)])
                ->all(),
        ]);
    }

    public function update(UpdateSettingsRequest $request, SubmissionDeadline $deadline, FrontMatter $frontMatter): RedirectResponse
    {
        $deadline->set($request->submissionsCutoff());
        $frontMatter->save($request->frontMatter());

        return redirect()->route('admin.settings.edit')->with('status', 'Settings saved.');
    }
}
