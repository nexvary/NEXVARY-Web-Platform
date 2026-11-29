<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ChangeOwnPasswordController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $arabic = app()->getLocale() === 'ar';
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'max:4096'],
            'password' => [
                'bail', 'required', 'string', 'max:255', 'different:current_password', 'confirmed', 'min:12',
                function (string $attribute, string $value, Closure $fail) use ($arabic): void {
                    if (str_contains($value, "\0")) {
                        $fail($arabic ? 'تحتوي كلمة المرور على محرف غير صالح.' : 'The password contains an invalid character.');
                    } elseif (config('hashing.driver', 'bcrypt') === 'bcrypt' && strlen($value) > 72) {
                        $fail($arabic ? 'يجب ألا تتجاوز كلمة المرور 72 بايت.' : 'The password must not exceed 72 bytes.');
                    }
                },
            ],
        ], $arabic ? [
            'current_password.required' => 'أدخل كلمة المرور الحالية.',
            'password.required' => 'أدخل كلمة المرور الجديدة.',
            'password.different' => 'اختر كلمة مرور مختلفة عن الحالية.',
            'password.confirmed' => 'كلمتا المرور الجديدتان غير متطابقتين.',
            'password.min' => 'يجب ألا تقل كلمة المرور الجديدة عن 12 حرفًا.',
            'password.max' => 'كلمة المرور الجديدة أطول من الحد المسموح.',
        ] : []);

        DB::transaction(function () use ($request, $validated, $arabic): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->getAuthIdentifier());

            if (! Hash::check($validated['current_password'], $user->getAuthPassword())) {
                throw ValidationException::withMessages([
                    'current_password' => $arabic ? 'كلمة المرور الحالية غير صحيحة.' : 'The current password is incorrect.',
                ]);
            }

            $user->password = Hash::make($validated['password']);
            $user->setRememberToken(Str::random(60));
            $user->save();
        }, 3);

        $request->session()->forget('auth.password_confirmed_at');
        $request->session()->regenerate(true);

        return redirect()->route('admin.users')->with('password_changed', true);
    }
}
