<?php

namespace App\Http\Controllers\CustomDesign;

use App\Http\Controllers\Controller;
use App\Models\CustomDesign;
use App\Models\CustomDesignTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class CustomDesignController extends Controller
{
    public function create()
    {
        $templates = CustomDesignTemplate::all();
        return view('custom_design.CustomDesignCreate', compact('templates'));
    }

    public function myOrders()
    {
        $orders = CustomDesign::where('user_id', Auth::id())->latest()->get();
        return view('custom_design.CustomDesignMyOrders', compact('orders'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_whatsapp'         => 'required|string|max:20',
            'sport'                     => 'required|in:Football,Basketball,Other',
            'jersey_type'               => 'required|string|max:100',
            'team_name'                 => 'required|string|max:50',
            'base_color'                => 'required|string|max:20',
            'player_name'               => 'required|string|max:30',
            'player_number'             => 'required|string|max:5',
            'custom_design_template_id' => 'nullable|exists:custom_design_templates,id',
            'uploaded_design'           => 'nullable|file|mimes:jpg,jpeg,png,pdf,svg|max:5120',
            'size'                      => 'required|in:S,M,L,XL,XXL',
            'quantity'                  => 'required|integer|min:1|max:500',
            'fit'                       => 'required|string|max:50',
            'additional_notes'          => 'nullable|string|max:1000',
        ]);

        $filePath = null;
        if ($request->hasFile('uploaded_design')) {
            $filePath = $request->file('uploaded_design')->store('custom_designs', 'public');
        }

        $unitPrice = 425000;
        if (!empty($validated['custom_design_template_id'])) {
            $template = CustomDesignTemplate::find($validated['custom_design_template_id']);
            if ($template) {
                $unitPrice = $template->base_price;
            }
        }

        $totalPrice = $unitPrice * $validated['quantity'];
        $orderCode = 'HTC-' . rand(100000, 999999);

        $customDesign = CustomDesign::create([
            'order_code'                => $orderCode,
            'user_id'                   => Auth::id(),
            'customer_whatsapp'         => $validated['customer_whatsapp'],
            'custom_design_template_id' => $validated['custom_design_template_id'] ?? null,
            'sport'                     => $validated['sport'],
            'jersey_type'               => $validated['jersey_type'],
            'team_name'                 => strtoupper($validated['team_name']),
            'base_color'                => $validated['base_color'],
            'player_name'               => strtoupper($validated['player_name']),
            'player_number'             => $validated['player_number'],
            'uploaded_design_path'      => $filePath,
            'size'                      => $validated['size'],
            'quantity'                  => $validated['quantity'],
            'fit'                       => $validated['fit'],
            'additional_notes'          => $validated['additional_notes'] ?? null,
            'unit_price'                => $unitPrice,
            'estimated_total'           => $totalPrice,
            'dp_amount'                 => $totalPrice * 0.5,
            'remaining_amount'          => $totalPrice,
            'status'                    => 'waiting_admin_approval',
        ]);

        return redirect()
            ->route('custom-design.preview', $customDesign->order_code)
            ->with('success', 'Pengajuan desain terkirim! Menunggu persetujuan Admin sebelum pembayaran.');
    }

    public function preview($orderCode)
    {
        $design = CustomDesign::with('template')->where('order_code', $orderCode)->firstOrFail();

        if (Auth::user()->role !== 'admin' && $design->user_id !== Auth::id()) {
            abort(403, 'Akses ditolak.');
        }

        return view('custom_design.CustomDesignPreview', compact('design'));
    }

    public function requestRevision(Request $request, $orderCode)
    {
        $design = CustomDesign::where('order_code', $orderCode)->firstOrFail();

        if (in_array($design->status, ['in_production', 'waiting_final_payment', 'shipped', 'completed'])) {
            return back()->with('error', 'Pesanan sudah masuk produksi, desain tidak dapat direvisi lagi.');
        }

        $validated = $request->validate([
            'revision_notes'  => 'required|string|max:1000',
            'uploaded_design' => 'nullable|file|mimes:jpg,jpeg,png,pdf,svg|max:5120',
        ]);

        if ($request->hasFile('uploaded_design')) {
            if ($design->uploaded_design_path) {
                Storage::disk('public')->delete($design->uploaded_design_path);
            }
            $design->uploaded_design_path = $request->file('uploaded_design')->store('custom_designs', 'public');
        }

        $design->update([
            'status'         => 'revision_requested',
            'revision_notes' => $validated['revision_notes'],
            'revision_count' => $design->revision_count + 1,
        ]);

        return back()->with('success', 'Permintaan revisi berhasil dikirim ke Admin.');
    }

    public function submitInitialPayment(Request $request, $orderCode)
    {
        $design = CustomDesign::where('order_code', $orderCode)->firstOrFail();

        $validated = $request->validate([
            'payment_scheme' => 'required|in:dp_50,full_payment',
            'payment_proof'  => 'required|image|mimes:jpg,jpeg,png|max:4096',
        ]);

        $proofPath = $request->file('payment_proof')->store('payment_proofs', 'public');
        $isFull = $validated['payment_scheme'] === 'full_payment';

        $design->update([
            'payment_scheme'      => $validated['payment_scheme'],
            'payment_status'      => $isFull ? 'paid_in_full' : 'dp_verified',
            'remaining_amount'    => $isFull ? 0 : ($design->estimated_total - $design->dp_amount),
            'dp_proof_path'       => $proofPath,
            'status'              => 'in_production',
            'production_progress' => 10,
        ]);

        $msg = $isFull
            ? 'Pembayaran Lunas diterima! Jersey kamu langsung masuk proses produksi.'
            : 'Pembayaran DP 50% diterima! Produksi dimulai. Pelunasan wajib dilakukan saat progres mencapai 50%.';

        return back()->with('success', $msg);
    }

    public function submitFinalPayment(Request $request, $orderCode)
    {
        $design = CustomDesign::where('order_code', $orderCode)->firstOrFail();

        $request->validate([
            'final_proof' => 'required|image|mimes:jpg,jpeg,png|max:4096',
        ]);

        $proofPath = $request->file('final_proof')->store('payment_proofs', 'public');

        $design->update([
            'payment_status'   => 'paid_in_full',
            'remaining_amount' => 0,
            'final_proof_path' => $proofPath,
            'status'           => 'in_production',
        ]);

        return back()->with('success', 'Bukti pelunasan berhasil dikirim! Admin akan melanjutkan produksi hingga 100%.');
    }

    public function confirmReceived($orderCode)
    {
        $design = CustomDesign::where('order_code', $orderCode)->firstOrFail();

        $design->update([
            'status' => 'completed',
        ]);

        return back()->with('success', 'Terima kasih! Pesanan Custom Jersey telah selesai.');
    }
}