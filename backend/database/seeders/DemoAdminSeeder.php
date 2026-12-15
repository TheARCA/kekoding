<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class DemoAdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('auth.demo_admin.password');
        $data = Validator::make([
            'email' => AccountInput::email(config('auth.demo_admin.email')),
            'password' => $password,
            'password_confirmation' => $password,
        ], [
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => AccountInput::passwordRules(),
        ])->validate();

        $user = User::firstOrCreate(['email' => $data['email']], [
            'name' => 'Administrator',
            'password' => Hash::make($data['password']),
            'role' => 'admin',
        ]);

        if ($user->role !== 'admin' || $user->status !== 'active') {
            throw new RuntimeException('Alamat email demo sudah terkait akun lain atau admin yang tidak aktif.');
        }
    }
}
