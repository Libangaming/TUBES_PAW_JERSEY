<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->isAdmin()) {
                AdminActivityLog::record(
                    'login',
                    'auth',
                    'Login ke workspace admin (' . Auth::user()->roleLabel() . ').',
                    User::class,
                    Auth::id(),
                    Auth::user()->email
                );
            }

            if (Auth::user()->isOwner()) {
                return redirect()->route('admin.dashboard')->with('success', 'Selamat datang, Pemilik!');
            }

            if (Auth::user()->isStaff()) {
                return redirect()->route('admin.orders')->with('success', 'Selamat datang, Staf!');
            }

            return redirect()->intended(route('home'))->with('success', 'Login berhasil!');
        }

        $user = User::where('email', $credentials['email'])->first();
        $field = $user ? 'password' : 'email';
        $message = $user
            ? 'Password yang kamu masukkan salah.'
            : 'Email tidak terdaftar.';

        return back()
            ->withErrors([$field => $message])
            ->withInput($request->only('email'));
    }

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'whatsapp_number' => ['required', 'regex:/^[0-9]+$/', 'min:9', 'max:15'],
            'address' => 'required|string|max:255',
            'password' => 'required|min:6|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'whatsapp_number.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp_number.regex' => 'Nomor HP/WhatsApp hanya boleh diisi angka (0-9).',
            'whatsapp_number.min' => 'Nomor HP/WhatsApp minimal 9 digit angka.',
            'whatsapp_number.max' => 'Nomor HP/WhatsApp maksimal 15 digit angka.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        if ($validator->fails()) {
            // Simpan input yang benar, kosongkan hanya bagian yang gagal validasi
            $preservedInput = $request->except(['password', 'password_confirmation']);
            foreach ($validator->errors()->keys() as $failedField) {
                unset($preservedInput[$failedField]);
            }

            return back()
                ->withErrors($validator)
                ->withInput($preservedInput);
        }

        $data = $validator->validated();

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'whatsapp_number' => $data['whatsapp_number'],
            'address' => $data['address'],
            'password' => Hash::make($data['password']),
            'role' => 'customer',
        ]);

        return redirect()->route('login')->with('success', 'Akun berhasil dibuat. Silakan login.');
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot_password');
    }

    public function sendResetPasswordLink(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.exists' => 'Email tersebut tidak terdaftar di sistem kami.',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($user->isAdmin()) {
            return back()
                ->withErrors(['email' => 'Reset password akun Pemilik/Staf hanya dapat dilakukan oleh Pemilik melalui menu Kelola Pengguna.'])
                ->withInput($request->only('email'));
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $validated['email']],
            [
                'token' => Hash::make($token),
                'created_at' => Carbon::now(),
            ]
        );

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $validated['email']]);

        Mail::raw(
            "Halo {$user->name},\n\n"
            . "Klik tautan berikut untuk mengatur ulang password akun Hoops & Threads Anda (berlaku 60 menit):\n"
            . "{$resetUrl}\n\n"
            . "Abaikan email ini jika Anda tidak merasa meminta reset password.",
            function ($message) use ($user): void {
                $message->to($user->email)->subject('Reset Password - Hoops & Threads');
            }
        );

        return back()->with('success', 'Tautan reset password telah dikirim ke email terdaftar. (Untuk demo lokal, cek log di storage/logs/laravel.log).');
    }

    public function showResetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset_password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|exists:users,email',
            'password' => 'required|min:6|confirmed',
        ], [
            'email.exists' => 'Email tidak ditemukan.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($user->isAdmin()) {
            return back()
                ->withErrors(['email' => 'Reset password akun Pemilik/Staf hanya dapat dilakukan oleh Pemilik melalui menu Kelola Pengguna.'])
                ->withInput($request->only('email'));
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (!$record || !Hash::check($validated['token'], $record->token)) {
            return back()
                ->withErrors(['email' => 'Token reset password tidak valid. Silakan ulangi permintaan lupa password.'])
                ->withInput($request->only('email'));
        }

        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

            return redirect()->route('password.request')
                ->with('error', 'Token reset password sudah kedaluwarsa. Silakan ajukan ulang.');
        }

        User::where('email', $validated['email'])->update([
            'password' => Hash::make($validated['password']),
        ]);

        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return redirect()->route('login')->with('success', 'Password berhasil diperbarui! Silakan login dengan password baru.');
    }

    public function logout(Request $request)
    {
        if (Auth::user()?->isAdmin()) {
            AdminActivityLog::record(
                'logout',
                'auth',
                'Logout dari workspace admin (' . Auth::user()->roleLabel() . ').',
                User::class,
                Auth::id(),
                Auth::user()->email
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Berhasil logout.');
    }
}
