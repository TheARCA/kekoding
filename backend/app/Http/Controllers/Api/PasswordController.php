<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordController
{
    public function change(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', AccountInput::bcryptLimit(...)],
            'password' => [...AccountInput::passwordRules(), 'different:current_password'],
        ]);

        DB::transaction(function () use ($request, $data) {
            // Compare with the locked password so simultaneous requests cannot reuse an old one.
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            abort_if($user->status !== 'active', 403, 'Akun tidak aktif.');
            if (!Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => ['Password saat ini tidak sesuai.']]);
            }
            $user->forceFill(['password' => Hash::make($data['password'])])->setRememberToken(Str::random(60));
            $user->save();
            $user->tokens()->delete();
            DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $user->email)->delete();
            DB::afterCommit(fn () => event(new PasswordReset($user)));
        }, attempts: 3);

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['data' => ['message' => 'Password diperbarui. Masuk kembali dengan password baru.']])->header('Cache-Control', 'no-store');
    }

    public function forgot(Request $request): JsonResponse
    {
        $request->merge(['email' => AccountInput::email($request->input('email'))]);
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);
        try {
            Password::sendResetLink($data + ['status' => 'active']);
        } catch (TransportExceptionInterface) {
            Log::warning('Pengiriman email reset password gagal.');
        }

        return response()->json(['data' => [
            'message' => 'Jika akun aktif terdaftar, tautan reset akan dikirim melalui email.',
        ]], 202);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->merge(['email' => AccountInput::email($request->input('email'))]);
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:255'],
            'password' => AccountInput::passwordRules(),
        ]);

        $status = DB::transaction(function () use ($data) {
            $user = User::where('email', $data['email'])->lockForUpdate()->first();

            if (!$user || $user->status !== 'active') {
                return Password::InvalidToken;
            }

            return Password::reset($data + ['status' => 'active'], function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
                $user->save();
                $user->tokens()->delete();

                DB::afterCommit(fn () => event(new PasswordReset($user)));
            });
        }, attempts: 3);

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['token' => ['Token reset tidak valid atau sudah kedaluwarsa.']]);
        }

        return response()->json(['data' => ['message' => 'Password berhasil diperbarui.']]);
    }
}
