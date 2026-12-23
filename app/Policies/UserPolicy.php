<?php

namespace App\Policies;

use App\Models\User;

/**
 * Rules on top of the "users:*" and "permissions:*" permissions, which keep
 * non-admins from taking over an admin account or extending their own access.
 */
class UserPolicy
{
    public function update(User $actor, User $user): bool
    {
        return $actor->hasPermission('users:edit') && ($actor->isAdmin() || ! $user->isAdmin());
    }

    public function changeStatus(User $actor, User $user): bool
    {
        return $actor->hasPermission('users:delete')
            && ! $user->is($actor)
            && ($actor->isAdmin() || ! $user->isAdmin());
    }

    public function changeRole(User $actor, User $user): bool
    {
        return $actor->isAdmin() && ! $user->is($actor);
    }

    /**
     * Setting someone's password gives access to their account, so only admins may do it.
     */
    public function setPassword(User $actor, User $user): bool
    {
        return $actor->isAdmin() || ! $user->exists;
    }

    public function managePermissions(User $actor, User $user): bool
    {
        return $actor->hasPermission('permissions:view')
            && $actor->hasPermission('permissions:edit')
            && ! $user->isAdmin()
            && ! $user->is($actor);
    }
}
