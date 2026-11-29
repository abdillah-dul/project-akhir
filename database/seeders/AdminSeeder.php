<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('dulauto.admin.name');
        $email = config('dulauto.admin.email');
        $password = config('dulauto.admin.password');

        if (! is_string($name) || trim($name) === ''
            || ! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($password) || strlen($password) < 8) {
            throw new InvalidArgumentException(
                'Set DULAUTO_ADMIN_NAME, DULAUTO_ADMIN_EMAIL, and an 8-character DULAUTO_ADMIN_PASSWORD before seeding.'
            );
        }

        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->name = $name;
            $user->password = Hash::make($password);
        }

        $user->role = 'Admin';
        $user->save();
    }
}
