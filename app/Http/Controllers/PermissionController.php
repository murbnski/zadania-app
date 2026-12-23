<?php

namespace App\Http\Controllers;

use App\Enums\Action;
use App\Enums\Module;
use App\Http\Requests\UpdatePermissionsRequest;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function index(Request $request): View
    {
        $module = Module::tryFrom($request->string('module')->toString()) ?? Module::Guide;
        $search = $request->string('search')->squish()->toString();

        return view('permissions.index', [
            'module' => $module,
            'search' => $search,
            'permissions' => $this->permissionsOf($module),
            'users' => User::search($search)
                ->with('permissions')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function update(UpdatePermissionsRequest $request, Module $module): RedirectResponse
    {
        $permissions = $this->permissionsOf($module);
        $grantable = $permissions->filter(
            fn (Permission $permission) => $request->user()->hasPermission($permission->name)
        );
        $users = User::with('permissions')->findMany($request->validated('users'));

        foreach ($users as $user) {
            Gate::authorize('managePermissions', $user);
        }

        DB::transaction(function () use ($request, $users, $permissions, $grantable) {
            foreach ($users as $user) {
                $actions = $request->actionsFor($user->id);

                // Permissions the editor does not have stay as they were.
                $selected = $permissions->filter(fn (Permission $permission) => $grantable->contains($permission)
                    ? in_array($permission->action->value, $actions, true)
                    : $user->permissions->contains($permission));

                // Actions kept above still require seeing the module.
                if ($selected->isNotEmpty()) {
                    $selected = $selected->merge($permissions->where('action', Action::View));
                }

                $user->permissions()->sync($user->permissions->diff($permissions)->merge($selected)->modelKeys());
            }
        });

        return back(fallback: route('permissions.index', ['module' => $module]))
            ->with('status', "Zapisano uprawnienia modułu: {$module->label()}.");
    }

    /**
     * @return Collection<int, Permission>
     */
    private function permissionsOf(Module $module): Collection
    {
        $order = array_column(Action::cases(), 'value');

        return Permission::where('module', $module)->get()
            ->sortBy(fn (Permission $permission) => array_search($permission->action->value, $order, true))
            ->values();
    }
}
