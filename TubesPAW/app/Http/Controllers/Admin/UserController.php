<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\AdminActivityLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $sortOptions = [
            'newest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'name_asc' => ['name', 'asc'],
            'name_desc' => ['name', 'desc'],
        ];
        $sort = $request->query('sort', 'newest');
        [$sortColumn, $sortDirection] = $sortOptions[$sort] ?? $sortOptions['newest'];
        $query = User::query()->orderBy($sortColumn, $sortDirection)->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($builder) use ($keyword) {
                $builder->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
                    ->orWhere('whatsapp_number', 'like', "%{$keyword}%");
            });
        }

        if (in_array($request->query('role'), ['owner', 'admin', 'customer'], true)) {
            $query->where('role', $request->query('role'));
        }

        $users = $query->paginate(10)->withQueryString();

        return view('admin.users', compact('users', 'sort'));
    }

    public function store(StoreUserRequest $request)
    {
        $user = User::create($request->validated());

        AdminActivityLog::record(
            'user_created',
            'users',
            "Menambahkan pengguna {$user->name} ({$user->email}) dengan role {$user->role}.",
            User::class,
            $user->id,
            $user->email
        );

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $user = User::findOrFail($id);
        if ($user->isOwner()) {
            return back()->with('error', 'Akun pemilik tidak dapat diubah dari menu ini.');
        }

        $validated = $request->validated();
        unset($validated['password_confirmation']);
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $user->update($validated);

        AdminActivityLog::record(
            'user_updated',
            'users',
            "Memperbarui data pengguna {$user->name} ({$user->email}, role: {$user->role}).",
            User::class,
            $user->id,
            $user->email
        );

        return back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy($id)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $user = User::findOrFail($id);
        if ($user->isOwner()) {
            return back()->with('error', 'Akun pemilik tidak dapat dihapus dari menu ini.');
        }
        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }
        if (Order::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Pengguna memiliki riwayat pesanan. Akun tidak dapat dihapus agar data transaksi tetap tersimpan.');
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $userId = $user->id;
        $user->delete();

        AdminActivityLog::record(
            'user_deleted',
            'users',
            "Menghapus pengguna {$userName} ({$userEmail}).",
            User::class,
            $userId,
            $userEmail
        );

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
