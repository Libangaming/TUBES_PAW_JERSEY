<?php

namespace App\Http\Controllers\CustomDesign;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CustomDesignAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('custom_design.CustomDesignLogin');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (Auth::user()->role === 'admin') {
                return redirect()->route('custom-design.admin.index')
                    ->with('success', 'Selamat datang kembali, Admin!');
            }

            return redirect()->intended(route('custom-design.create'))
                ->with('success', 'Login berhasil! Silakan lanjutkan pesanan custom jersey-mu.');
        }

        return back()->with('error', 'Email atau password salah.')->withInput();
    }

    public function showRegisterForm()
    {
        return view('custom_design.CustomDesignRegister');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'whatsapp_number' => 'required|string|max:20',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'whatsapp_number' => $validated['whatsapp_number'],
            'password' => Hash::make($validated['password']),
            'role' => 'customer',
        ]);

        Auth::login($user);

        return redirect()->route('custom-design.create')
            ->with('success', 'Akun berhasil dibuat! Kamu sekarang bisa mengajukan desain custom.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('custom-design.create')
            ->with('success', 'Kamu telah berhasil logout.');
    }
}