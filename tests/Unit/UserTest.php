<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null, string, string}>
     */
    public static function names(): array
    {
        return [
            'both names' => ['Jan', 'Kowalski', 'Jan Kowalski', 'JK'],
            'polish letters in lower case' => ['łukasz', 'żak', 'łukasz żak', 'ŁŻ'],
            'double last name' => ['Anna', 'Nowak-Lis', 'Anna Nowak-Lis', 'AN'],
            'no last name' => ['Jan', null, 'Jan', 'J'],
            'no first name' => [null, 'Kowalski', 'Kowalski', 'K'],
            'no names' => [null, null, '', ''],
        ];
    }

    #[DataProvider('names')]
    public function test_full_name_and_initials(?string $first, ?string $last, string $fullName, string $initials): void
    {
        $user = new User(['first_name' => $first, 'last_name' => $last]);

        $this->assertSame($fullName, $user->full_name);
        $this->assertSame($initials, $user->initials);
    }
}
