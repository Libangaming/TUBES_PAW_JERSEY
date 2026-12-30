<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityLogController extends Controller
{
    public const MODULES = [
        'orders' => 'Pesanan',
        'products' => 'Produk',
        'templates' => 'Template Custom',
        'users' => 'Pengguna',
        'auth' => 'Login / Logout',
        'profile' => 'Profil',
    ];

    public function index(Request $request)
    {
        abort_unless(Auth::user()->isOwner(), 403);

        $query = AdminActivityLog::with('user')->latest()->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $keyword = trim((string) $request->query('search'));
            $query->where(function ($q) use ($keyword) {
                $q->where('description', 'like', "%{$keyword}%")
                    ->orWhere('actor_name', 'like', "%{$keyword}%")
                    ->orWhere('target_label', 'like', "%{$keyword}%")
                    ->orWhere('action', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        if (in_array($request->query('role'), ['admin', 'owner'], true)) {
            $query->where('actor_role', $request->query('role'));
        }

        if ($request->filled('module') && array_key_exists($request->query('module'), self::MODULES)) {
            $query->where('module', $request->query('module'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->query('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->query('end_date'));
        }

        $logs = $query->paginate(15)->withQueryString();
        $actors = User::whereIn('role', ['owner', 'admin'])->orderBy('name')->get(['id', 'name', 'role']);
        $modules = self::MODULES;

        return view('admin.activity_logs', compact('logs', 'actors', 'modules'));
    }
}
