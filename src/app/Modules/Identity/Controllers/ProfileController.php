<?php

namespace App\Modules\Identity\Controllers;

use App\Modules\Identity\Actions\ShowProfile;
use App\Modules\Identity\Models\User;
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
        ]);
    }
}
