<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin() { return view('home.login'); }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            return Auth::user()->role === 'admin'
                ? redirect()->route('admin.dashboard')->with('success', 'Selamat datang, Admin!')
                : redirect()->intended(route('home'))->with('success', 'Login berhasil!');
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

    public function showRegister() { return view('home.register'); }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users',
            'whatsapp_number' => 'required|string|max:20',
            'address' => 'required|string|max:255',
            'password' => 'required|min:6|confirmed',
        ]);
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

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('success', 'Berhasil logout.');
    }
}