<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateProductionAdmin extends Command
{
    protected $signature = 'app:create-admin';
    protected $description = 'Buat admin produksi melalui prompt privat tanpa password pada argumen shell';

    public function handle(): int
    {
        if (!app()->environment('production') || !$this->input->isInteractive()) {
            $this->error('Gunakan terminal interaktif pada lingkungan production.');
            return self::FAILURE;
        }
        $name = $this->ask('Nama administrator');
        $email = AccountInput::email($this->ask('Email administrator yang dapat menerima verifikasi'));
        $password = $this->secret('Password baru (minimal 12 karakter)');
        $confirmation = $this->secret('Ulangi password');
        $validator = Validator::make(['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation], [
            'name' => 'required|string|max:255', 'email' => 'required|email|max:254|unique:users,email', 'password' => AccountInput::passwordRules(),
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) $this->error($message);
            return self::FAILURE;
        }
        User::forceCreate(['name' => $name, 'email' => $email, 'password' => Hash::make($password), 'role' => 'admin', 'status' => 'active', 'first_login_without_otp' => true]);
        $this->info('Admin dibuat. Buka halaman masuk dan isi kredensial untuk meminta verifikasi email. Sesudah verifikasi, login pertama tidak meminta OTP.');
        return self::SUCCESS;
    }
}
