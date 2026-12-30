<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminProfileRequest;
use App\Models\AdminActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function edit()
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        return view('admin.profile', ['admin' => Auth::user()]);
    }

    public function update(UpdateAdminProfileRequest $request)
    {
        /** @var \App\Models\User $admin */
        $admin = Auth::user();
        $validated = $request->validated();

        unset($validated['profile_photo'], $validated['password_confirmation']);
        $newPhotoPath = null;
        if ($request->hasFile('profile_photo')) {
            $newPhotoPath = $request->file('profile_photo')->store('profile-photos', 'public');
            $validated['profile_photo_path'] = $newPhotoPath;
        }
        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $oldPhotoPath = $admin->profile_photo_path;
        $admin->update($validated);

        if ($newPhotoPath && $oldPhotoPath && $oldPhotoPath !== $newPhotoPath) {
            Storage::disk('public')->delete($oldPhotoPath);
        }

        AdminActivityLog::record(
            'profile_updated',
            'profile',
            "Memperbarui profil akun {$admin->name}.",
            get_class($admin),
            $admin->id,
            $admin->email
        );

        return redirect()->route('admin.profile')->with('success', 'Profil admin berhasil diperbarui.');
    }
}
