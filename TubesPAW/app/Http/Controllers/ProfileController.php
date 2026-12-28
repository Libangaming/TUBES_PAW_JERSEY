<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        if (Auth::user()?->isAdmin()) {
            return redirect()->route('admin.profile');
        }

        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.profile');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'whatsapp_number' => ['nullable', 'regex:/^[0-9]+$/', 'min:9', 'max:15'],
            'address' => 'nullable|string|max:255',
            'profile_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'current_password' => 'nullable|string|required_with:password|current_password',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'whatsapp_number.regex' => 'Nomor HP/WhatsApp hanya boleh diisi angka.',
        ]);

        unset($validated['profile_photo'], $validated['current_password']);
        $oldPhotoPath = $user->profile_photo_path;

        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        if ($request->hasFile('profile_photo') && $oldPhotoPath && $oldPhotoPath !== $user->profile_photo_path) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }
}
