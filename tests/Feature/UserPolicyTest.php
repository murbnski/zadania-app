<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = [
        'users:view', 'users:add', 'users:edit', 'users:delete',
        'permissions:view', 'permissions:edit',
    ];

    /**
     * Ability, the actor's permissions (null for an admin), the target and the expected decision.
     *
     * @return array<string, array{string, array<int, string>|null, string, bool}>
     */
    public static function decisions(): array
    {
        $without = fn (string $name) => array_values(array_diff(self::ALL, [$name]));

        return [
            'admin updates a user' => ['update', null, 'user', true],
            'admin updates another admin' => ['update', null, 'admin', true],
            'editor updates a user' => ['update', ['users:edit'], 'user', true],
            'editor updates themselves' => ['update', ['users:edit'], 'self', true],
            'editor updates an admin' => ['update', self::ALL, 'admin', false],
            'update without users:edit' => ['update', $without('users:edit'), 'user', false],

            'admin changes the status of a user' => ['changeStatus', null, 'user', true],
            'admin changes the status of another admin' => ['changeStatus', null, 'admin', true],
            'admin changes their own status' => ['changeStatus', null, 'self', false],
            'users:delete changes the status of a user' => ['changeStatus', ['users:delete'], 'user', true],
            'users:delete changes the status of an admin' => ['changeStatus', self::ALL, 'admin', false],
            'users:delete changes their own status' => ['changeStatus', self::ALL, 'self', false],
            'status change without users:delete' => ['changeStatus', $without('users:delete'), 'user', false],

            'admin changes the role of a user' => ['changeRole', null, 'user', true],
            'admin changes their own role' => ['changeRole', null, 'self', false],
            'non-admin changes the role of a user' => ['changeRole', self::ALL, 'user', false],
            'non-admin sets the role of a new account' => ['changeRole', self::ALL, 'new', false],

            'admin sets the password of a user' => ['setPassword', null, 'user', true],
            'non-admin sets the password of a new account' => ['setPassword', self::ALL, 'new', true],
            'non-admin sets the password of a user' => ['setPassword', self::ALL, 'user', false],

            'admin manages the permissions of a user' => ['managePermissions', null, 'user', true],
            'admin manages the permissions of an admin' => ['managePermissions', null, 'admin', false],
            'editor manages the permissions of a user' => ['managePermissions', ['permissions:view', 'permissions:edit'], 'user', true],
            'editor manages the permissions of an admin' => ['managePermissions', self::ALL, 'admin', false],
            'editor manages their own permissions' => ['managePermissions', self::ALL, 'self', false],
            'permissions without permissions:edit' => ['managePermissions', $without('permissions:edit'), 'user', false],
            'permissions without permissions:view' => ['managePermissions', $without('permissions:view'), 'user', false],
        ];
    }

    /**
     * @param  array<int, string>|null  $permissions
     */
    #[DataProvider('decisions')]
    public function test_policy_decides(string $ability, ?array $permissions, string $target, bool $allowed): void
    {
        $actor = $permissions === null
            ? User::factory()->admin()->create()
            : User::factory()->withPermissions(...$permissions)->create();

        $user = match ($target) {
            'self' => $actor,
            'user' => User::factory()->create(),
            'admin' => User::factory()->admin()->create(),
            'new' => new User,
        };

        $this->assertSame($allowed, $actor->can($ability, $user));
    }
}
