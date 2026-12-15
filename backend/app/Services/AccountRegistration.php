<?php

namespace App\Services;

use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AccountRegistration
{
    public function create(Request $request): User
    {
        $request->merge(['email' => AccountInput::email($request->input('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'password' => AccountInput::passwordRules(),
        ]);

        try {
            $user = new User([...$data, 'password' => Hash::make($data['password'])]);
            $user->forceFill(['first_login_without_otp' => true])->save();
            return $user;
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => ['Alamat email sudah digunakan.']]);
        }
    }
}
