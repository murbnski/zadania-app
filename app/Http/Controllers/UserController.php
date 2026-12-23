<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->squish()->toString();
        $status = $request->string('status')->toString();

        $users = User::query()
            ->when($search !== '', function (Builder $query) use ($search) {
                // Every word must match, so "Jan Kowalski" finds the full name.
                foreach (explode(' ', $search) as $word) {
                    $query->whereAny(['first_name', 'last_name', 'email'], 'like', "%{$word}%");
                }
            })
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', ['users' => $users, 'search' => $search, 'status' => $status]);
    }

    public function create(): View
    {
        return view('users.create', ['user' => new User]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $user = User::create($request->userData());

        return redirect()->route('users.index')->with('status', "Dodano użytkownika: {$user->full_name}.");
    }

    public function edit(User $user): View
    {
        return view('users.edit', ['user' => $user]);
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->userData());

        return redirect()->route('users.index')->with('status', "Zapisano zmiany: {$user->full_name}.");
    }
}
