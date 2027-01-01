<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Users\ProfileActivityService;
use Illuminate\Contracts\View\View;

class ProfileController extends Controller
{
    public function show(User $user, ProfileActivityService $activity): View
    {
        $campaigns = $user->campaigns()->public(false)->front()->orderBy('campaigns.id')->paginate(12);

        return view('users.profile')
            ->with('user', $user)
            ->with('entries', $user->createdEntitiesCount())
            ->with('plugins', $user->publicPluginCount())
            ->with('activity', $activity->user($user)->summary())
            ->with('campaigns', $campaigns);
    }
}
