<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomDesign;
use App\Models\CustomDesignTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CustomDesignAdminController extends Controller
{
    public function index()
    {
        $stats = [
            'total_orders'     => CustomDesign::count(),
            'waiting_approval' => CustomDesign::whereIn('status', ['waiting_admin_approval', 'revision_requested'])->count(),
            'in_production'    => CustomDesign::whereIn('status', ['in_production', 'waiting_final_payment', 'ready_to_ship'])->count(),
            'completed'        => CustomDesign::where('status', 'completed')->count(),
            'total_revenue'    => CustomDesign::where('payment_status', 'paid_in_full')->sum('estimated_total')
                                + CustomDesign::where('payment_status', 'dp_verified')->sum('dp_amount'),
        ];

        $recentDesigns = CustomDesign::with(['user', 'template'])->latest()->take(5)->get();

        // Data 4 Chart Dashboard (database-agnostic untuk 6 bulan terakhir)
        $startMonth = Carbon::now()->subMonths(5)->startOfMonth();
        $designsForCharts = CustomDesign::where('created_at', '>=', $startMonth)->get();
        $allDesigns = CustomDesign::all();

        $monthLabels = [];
        $buyersSeries = [];
        $revenueSeries = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $key = $month->format('Y-m');
            $monthLabels[] = $month->format('M Y');

            $monthItems = $designsForCharts->filter(fn ($d) => $d->created_at && $d->created_at->format('Y-m') === $key);
            $buyersSeries[] = $monthItems->pluck('user_id')->filter()->unique()->count();
            $revenueSeries[] = (int) $monthItems->sum(function ($d) {
                if ($d->payment_status === 'paid_in_full') {
                    return (float) $d->estimated_total;
                }
                if ($d->payment_status === 'dp_verified') {
                    return (float) $d->dp_amount;
                }
                return 0;
            });
        }

        $chartData = [
            'months' => $monthLabels,
            'buyers' => $buyersSeries,
            'revenue' => $revenueSeries,
            'production' => [
                'labels' => ['Approval', 'Produksi', 'Pelunasan', 'Siap Kirim', 'Dikirim', 'Selesai'],
                'values' => [
                    (int) $allDesigns->whereIn('status', ['waiting_admin_approval', 'revision_requested', 'approved_waiting_payment'])->sum('quantity'),
                    (int) $allDesigns->where('status', 'in_production')->sum('quantity'),
                    (int) $allDesigns->where('status', 'waiting_final_payment')->sum('quantity'),
                    (int) $allDesigns->where('status', 'ready_to_ship')->sum('quantity'),
                    (int) $allDesigns->where('status', 'shipped')->sum('quantity'),
                    (int) $allDesigns->where('status', 'completed')->sum('quantity'),
                ],
            ],
            'payment_status' => [
                'labels' => ['Belum Bayar', 'DP 50%', 'Lunas 100%'],
                'values' => [
                    $allDesigns->whereNotIn('payment_status', ['dp_verified', 'paid_in_full'])->count(),
                    $allDesigns->where('payment_status', 'dp_verified')->count(),
                    $allDesigns->where('payment_status', 'paid_in_full')->count(),
                ],
            ],
        ];

        return view('admin.CustomDesignAdminDashboard', compact('stats', 'recentDesigns', 'chartData'));
    }

    public function orders(Request $request)
    {
        $query = CustomDesign::with(['user', 'template'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $designs = $query->get();
        return view('admin.CustomDesignAdminOrders', compact('designs'));
    }

    public function approveDesign(Request $request, $id)
    {
        $design = CustomDesign::findOrFail($id);

        $design->update([
            'status'      => 'approved_waiting_payment',
            'admin_notes' => $request->input('admin_notes', 'Desain disetujui. Silakan pilih pembayaran DP 50% atau Lunas.'),
        ]);

        return back()->with('success', 'Pengajuan desain disetujui! Klik tombol "Konfirmasi ke WA" untuk mengirim tagihan ke customer.');
    }

    public function updateProgress(Request $request, $id)
    {
        $design = CustomDesign::findOrFail($id);
        $targetProgress = (int) $request->input('production_progress');

        if ($targetProgress > 50 && $design->payment_status !== 'paid_in_full') {
            return back()->with('error', 'Customer baru membayar DP 50%! Wajib lunasi sisa pembayaran sebelum progres dilanjutkan ke 100%.');
        }

        $newStatus = $design->status;
        if ($targetProgress === 50 && $design->payment_status === 'dp_verified') {
            $newStatus = 'waiting_final_payment';
        } elseif ($targetProgress === 100) {
            $newStatus = 'ready_to_ship';
        }

        $design->update([
            'production_progress' => $targetProgress,
            'status'              => $newStatus,
        ]);

        if ($newStatus === 'waiting_final_payment') {
            return back()->with('success', 'Progres diset ke 50%. Silakan klik tombol Reminder Pelunasan WA untuk menagih sisa 50%!');
        }

        return back()->with('success', "Progres produksi diperbarui menjadi {$targetProgress}%.");
    }

    public function shipOrder(Request $request, $id)
    {
        $design = CustomDesign::findOrFail($id);

        if ($design->payment_status !== 'paid_in_full') {
            return back()->with('error', 'Pesanan belum lunas, tidak dapat dikirim!');
        }

        $validated = $request->validate([
            'courier_name'    => 'required|string|max:50',
            'tracking_number' => 'required|string|max:100',
        ]);

        $design->update([
            'courier_name'        => strtoupper($validated['courier_name']),
            'tracking_number'     => strtoupper($validated['tracking_number']),
            'production_progress' => 100,
            'status'              => 'shipped',
        ]);

        return back()->with('success', 'Resi tersimpan dan status diubah menjadi Dikirim!');
    }

    public function templates()
    {
        $templates = CustomDesignTemplate::withCount('customDesigns')->get();
        return view('admin.CustomDesignAdminTemplates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'code'          => 'required|string|max:20|unique:custom_design_templates,code',
            'name'          => 'required|string|max:100',
            'default_color' => 'required|string|max:20',
            'accent_color'  => 'required|string|max:20',
            'base_price'    => 'required|numeric|min:50000',
            'description'   => 'nullable|string|max:255',
        ]);

        CustomDesignTemplate::create($validated);
        return back()->with('success', 'Template jersey baru berhasil ditambahkan!');
    }

    public function destroyTemplate($id)
    {
        CustomDesignTemplate::findOrFail($id)->delete();
        return back()->with('success', 'Template berhasil dihapus.');
    }

    public function customers()
    {
        $customers = User::where('role', 'customer')->latest()->get();
        return view('admin.CustomDesignAdminCustomers', compact('customers'));
    }

    public function rejectDesign(Request $request, $id)
    {
        $design = CustomDesign::findOrFail($id);

        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $design->update([
            'status'      => 'rejected',
            'admin_notes' => $validated['admin_notes'] ?? 'Pesanan ditolak oleh Admin.',
        ]);

        return back()->with('success', 'Pesanan berhasil ditolak.');
    }

    public function destroyOrder($id)
    {
        $design = CustomDesign::findOrFail($id);
        $design->delete();

        return back()->with('success', 'Pesanan berhasil dihapus.');
    }

    public function profile()
    {
        return view('admin.CustomDesignAdminProfile', [
            'admin' => auth()->user(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $admin = auth()->user();

        $validated = $request->validate([
            'name'            => 'required|string|max:100',
            'email'           => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($admin->id)],
            'whatsapp_number' => 'nullable|string|max:20',
            'profile_photo'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'password'        => 'nullable|string|min:6|confirmed',
        ]);

        $data = [
            'name'            => $validated['name'],
            'email'           => $validated['email'],
            'whatsapp_number' => $validated['whatsapp_number'] ?? $admin->whatsapp_number,
        ];

        if ($request->hasFile('profile_photo')) {
            if ($admin->profile_photo_path && Storage::disk('public')->exists($admin->profile_photo_path)) {
                Storage::disk('public')->delete($admin->profile_photo_path);
            }
            $data['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
        }

        if (!empty($validated['password'])) {
            $data['password'] = $validated['password'];
        }

        $admin->update($data);

        return back()->with('success', 'Profil admin berhasil diperbarui!');
    }
}