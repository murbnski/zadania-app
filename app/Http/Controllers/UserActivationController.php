<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;

class UserActivationController extends Controller
{
    public function store(User $user): RedirectResponse
    {
        $user->update(['is_active' => true]);

        return back()->with('status', "Aktywowano konto: {$user->full_name}.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->update(['is_active' => false]);

        return back()->with('status', "Dezaktywowano konto: {$user->full_name}.");
    }
}
