<?php

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Actions\ShowProfile;
use App\Modules\Identity\Actions\UpdatePreferences;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Requests\PreferencesRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController
{
    public function edit(Request $request, ShowProfile $showProfile): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Identity/Profile', [
            'profile' => $showProfile->handle($user),
            'perPageOptions' => User::PER_PAGE_OPTIONS,
        ]);
    }

    public function updatePreferences(PreferencesRequest $request, UpdatePreferences $updatePreferences): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updatePreferences->handle($user, $request->integer('per_page'));

        // A status key, as Fortify's profile forms use.
        return redirect()->route('profile.edit')->with('status', 'preferences-updated');
    }
}
