<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const PRODUCTION_STAGES = [
        'buat_sampel' => ['step' => 0, 'label' => 'Pembuatan Sampel', 'short' => 'Pembuatan Sampel', 'duration' => '2-3 Hari Kerja'],
        'sampel_disetujui' => ['step' => 1, 'label' => '1. Sampel disetujui', 'short' => 'Sampel disetujui', 'duration' => '1 Hari Kerja'],
        'finalisasi_desain_ukuran' => ['step' => 2, 'label' => '2. Finalisasi desain & ukuran', 'short' => 'Finalisasi desain & ukuran', 'duration' => '1-2 Hari Kerja'],
        'printing_sublimasi' => ['step' => 3, 'label' => '3. Printing sublimasi', 'short' => 'Printing sublimasi', 'duration' => '2-3 Hari Kerja'],
        'cutting' => ['step' => 4, 'label' => '4. Cutting (pemotongan)', 'short' => 'Cutting (pemotongan)', 'duration' => '1 Hari Kerja'],
        'sewing' => ['step' => 5, 'label' => '5. Sewing (penjahitan)', 'short' => 'Sewing (penjahitan)', 'duration' => '3-4 Hari Kerja'],
        'qc' => ['step' => 6, 'label' => '6. QC', 'short' => 'QC', 'duration' => '1 Hari Kerja'],
        'finishing_packing' => ['step' => 7, 'label' => '7. Finishing & packing', 'short' => 'Finishing & packing', 'duration' => '1 Hari Kerja'],
        'pengiriman' => ['step' => 8, 'label' => '8. Pengiriman', 'short' => 'Pengiriman', 'duration' => '2-10 Hari Kerja (sesuai wilayah)'],
    ];

    public const ESTIMATION_SUMMARY = [
        'regular' => [
            'title' => 'Produk Ready Stock',
            'items' => [
                ['label' => 'Verifikasi & Packing', 'duration' => '1 Hari Kerja'],
                ['label' => 'Pengiriman Pulau Jawa', 'duration' => '1-3 Hari Kerja'],
                ['label' => 'Pengiriman Luar Pulau', 'duration' => '3-10 Hari Kerja'],
            ],
            'total' => '2-4 Hari Kerja (Pulau Jawa) / 4-11 Hari Kerja (Luar Pulau)',
        ],
        'custom' => [
            'title' => 'Custom Jersey Studio',
            'items' => [
                ['label' => 'Review & Approval Desain', 'duration' => '1 Hari Kerja'],
                ['label' => 'Pembuatan Sampel', 'duration' => '2-3 Hari Kerja'],
                ['label' => 'Finalisasi Desain & Ukuran', 'duration' => '1-2 Hari Kerja'],
                ['label' => 'Printing Sublimasi', 'duration' => '2-3 Hari Kerja'],
                ['label' => 'Cutting (Pemotongan)', 'duration' => '1 Hari Kerja'],
                ['label' => 'Sewing (Penjahitan)', 'duration' => '3-4 Hari Kerja'],
                ['label' => 'QC & Finishing Packing', 'duration' => '1-2 Hari Kerja'],
            ],
            'total' => '10-14 Hari Kerja (belum termasuk pengiriman)',
            'note' => 'Pesanan di atas 30 pcs membutuhkan tambahan waktu sekitar +2-3 Hari Kerja.',
        ],
    ];

    public const SHIPPING_ZONES = [
        'jawa_barat' => [
            'label' => 'Jawa Barat & Jabodetabek (Pulau Jawa)',
            'is_outer_island' => false,
            'supported' => true,
            'base_cost' => 15000,
            'outer_surcharge' => 0,
            'cargo_per_block' => 0,
            'max_qty' => 500,
            'estimate' => '1-2 Hari Kerja',
        ],
        'jawa_lainnya' => [
            'label' => 'Pulau Jawa Lainnya (Jateng, DIY, Jatim, Banten)',
            'is_outer_island' => false,
            'supported' => true,
            'base_cost' => 25000,
            'outer_surcharge' => 0,
            'cargo_per_block' => 0,
            'max_qty' => 500,
            'estimate' => '2-3 Hari Kerja',
        ],
        'sumatera_bali' => [
            'label' => 'Sumatera, Bali & NTB (Luar Pulau)',
            'is_outer_island' => true,
            'supported' => true,
            'base_cost' => 25000,
            'outer_surcharge' => 30000,
            'cargo_per_block' => 15000,
            'max_qty' => 200,
            'estimate' => '3-5 Hari Kerja',
        ],
        'kalimantan_sulawesi' => [
            'label' => 'Kalimantan & Sulawesi (Luar Pulau)',
            'is_outer_island' => true,
            'supported' => true,
            'base_cost' => 25000,
            'outer_surcharge' => 45000,
            'cargo_per_block' => 20000,
            'max_qty' => 150,
            'estimate' => '4-6 Hari Kerja',
        ],
        'ntt_maluku_papua' => [
            'label' => 'NTT, Maluku & Papua (Luar Pulau - Zona Jauh)',
            'is_outer_island' => true,
            'supported' => true,
            'base_cost' => 25000,
            'outer_surcharge' => 75000,
            'cargo_per_block' => 25000,
            'max_qty' => 50,
            'estimate' => '6-10 Hari Kerja',
        ],
        'luar_negeri' => [
            'label' => 'Luar Negeri / Internasional (Tidak Tersedia)',
            'is_outer_island' => true,
            'supported' => false,
            'base_cost' => 0,
            'outer_surcharge' => 0,
            'cargo_per_block' => 0,
            'max_qty' => 0,
            'estimate' => 'Tidak Didukung',
        ],
    ];

    public const OUTER_ISLAND_BLOCKED_COURIERS = [
        'GoSend / GrabExpress',
        'Ambil di Toko',
    ];

    public const COURIERS = [
        'JNE',
        'J&T Express',
        'SiCepat',
        'AnterAja',
        'Pos Indonesia',
        'Ninja Xpress',
        'GoSend / GrabExpress',
        'Ambil di Toko',
    ];

    protected $fillable = [
        'order_code',
        'user_id',
        'order_type',
        'subtotal',
        'shipping_cost',
        'grand_total',
        'status',
        'rejection_notes',
    ];

    public static function calculateShipping(string $region, float $subtotal, int $totalQty = 1): array
    {
        $zone = self::SHIPPING_ZONES[$region] ?? self::SHIPPING_ZONES['jawa_lainnya'];
        $resolvedRegion = array_key_exists($region, self::SHIPPING_ZONES) ? $region : 'jawa_lainnya';
        $totalQty = max(1, $totalQty);

        if (!$zone['supported']) {
            return [
                'region' => $resolvedRegion,
                'label' => $zone['label'],
                'supported' => false,
                'is_outer_island' => true,
                'base_cost' => 0,
                'outer_surcharge' => 0,
                'cargo_surcharge' => 0,
                'surcharge' => 0,
                'total_shipping' => 0,
                'free_base_shipping' => false,
                'max_qty' => 0,
                'estimate' => $zone['estimate'],
            ];
        }

        $freeBaseShipping = $subtotal >= 750000;
        $baseCost = $freeBaseShipping ? 0 : (int) $zone['base_cost'];
        $outerSurcharge = (int) $zone['outer_surcharge'];
        $cargoSurcharge = ($zone['is_outer_island'] && $totalQty > 15)
            ? intdiv($totalQty - 1, 15) * (int) $zone['cargo_per_block']
            : 0;
        $surcharge = $outerSurcharge + $cargoSurcharge;

        return [
            'region' => $resolvedRegion,
            'label' => $zone['label'],
            'supported' => true,
            'is_outer_island' => (bool) $zone['is_outer_island'],
            'base_cost' => $baseCost,
            'outer_surcharge' => $outerSurcharge,
            'cargo_surcharge' => $cargoSurcharge,
            'surcharge' => $surcharge,
            'total_shipping' => $baseCost + $surcharge,
            'free_base_shipping' => $freeBaseShipping,
            'max_qty' => (int) $zone['max_qty'],
            'estimate' => $zone['estimate'],
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function checkout()
    {
        return $this->hasOne(OrderCheckout::class);
    }

    public function payment()
    {
        return $this->hasOne(OrderPayment::class);
    }

    public function progress()
    {
        return $this->hasOne(OrderProgress::class);
    }

    public function customDesign()
    {
        return $this->hasOne(OrderCustomDesign::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getFormattedWhatsappAttribute(): string
    {
        $raw = $this->checkout?->whatsapp_number ?? '';
        $phone = preg_replace('/[^0-9]/', '', $raw);

        return str_starts_with($phone, '0') ? '62' . substr($phone, 1) : $phone;
    }

    public function isPaidInFull(): bool
    {
        return ($this->payment?->payment_status ?? 'unpaid') === 'paid_in_full';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'waiting_admin_approval' => 'Menunggu Approval',
            'revision_requested' => 'Revisi Diajukan',
            'waiting_payment' => 'Menunggu Pembayaran',
            'in_production' => 'Dalam Produksi',
            'waiting_final_payment' => 'Menunggu Pelunasan',
            'ready_to_ship' => 'Siap Dikirim',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucwords(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'waiting_admin_approval', 'revision_requested', 'waiting_payment', 'waiting_final_payment' => 'bg-warning text-dark',
            'in_production' => 'bg-info text-dark',
            'ready_to_ship', 'shipped' => 'bg-primary',
            'completed' => 'bg-success',
            'rejected' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment?->payment_status ?? 'unpaid') {
            'paid_in_full' => 'Lunas',
            'dp_verified' => 'DP 50% Terverifikasi',
            default => 'Belum Bayar',
        };
    }

    public function paymentStatusBadgeClass(): string
    {
        return match ($this->payment?->payment_status ?? 'unpaid') {
            'paid_in_full' => 'bg-success',
            'dp_verified' => 'bg-warning text-dark',
            default => 'bg-secondary',
        };
    }

    public function hasAvailableReceipt(): bool
    {
        return $this->getProgressStepNumber() >= 7
            || in_array($this->status, ['ready_to_ship', 'shipped', 'completed'], true);
    }

    public function getProgressStepNumber(): int
    {
        return (int) ($this->progress?->stage_step ?? 0);
    }

    public function getProgressPercentAttribute(): int
    {
        if ($this->status === 'completed') {
            return 100;
        }

        $step = $this->getProgressStepNumber();
        if ($step <= 0) {
            return ($this->progress?->stage_code === 'buat_sampel') ? 8 : 0;
        }

        return (int) round(min(8, $step) / 8 * 100);
    }

    public function buildWhatsappMessage(string $type): string
    {
        $name = $this->checkout?->recipient_name ?? ($this->user?->name ?? 'Customer');
        $remaining = number_format((float) ($this->payment?->remaining_amount ?? 0), 0, ',', '.');
        $grandTotal = number_format((float) $this->grand_total, 0, ',', '.');
        $stageLabel = $this->progress?->stage_label ?? 'Pembuatan Sampel';
        $courier = $this->checkout?->courier_name ?? '-';
        $tracking = $this->checkout?->tracking_number ?? '-';

        $body = match ($type) {
            'approval' => "Kode pemesanan : {$this->order_code}\n"
                . "Pengajuan desain custom jersey kamu telah DISETUJUI.\n"
                . "Silakan lakukan pembayaran awal melalui halaman Pesanan Saya agar pembuatan sampel segera dimulai.\n"
                . "Total tagihan : Rp.{$grandTotal}",

            'sample_confirm' => "Kode pemesanan : {$this->order_code}\n"
                . "Progres Jersey Kamu saat ini berada di tahap Pembuatan Sampel.\n"
                . "Mohon konfirmasi kesesuaian desain, cuttingan, warna, dan ukuran sampel melalui chat ini agar kami bisa lanjut ke tahap berikutnya.",

            'final_payment_reminder' => "Kode pemesanan : {$this->order_code}\n"
                . "Progres Jersey Kamu sudah masuk ke tahap (printing),\n"
                . "Mohon untuk melunasi pembayaran agar bisa dilanjut progress pembuatan jerseynya\n"
                . "Total tagihan : Rp.{$remaining}",

            'paid_confirmed' => "Kode pemesanan : {$this->order_code}\n"
                . "Pembayaran kamu sudah kami terima LUNAS.\n"
                . "Progres produksi jersey akan segera dilanjutkan ke tahap Printing sublimasi.",

            'qc' => "Kode pemesanan : {$this->order_code}\n"
                . "Progres Jersey Kamu sudah masuk ke tahap 6. QC (Quality Control).\n"
                . "Tim kami sedang melakukan pengecekan kualitas bahan, jahitan, sablon, dan ukuran sebelum masuk ke tahap packing.",

            'finishing_packing' => "Kode pemesanan : {$this->order_code}\n"
                . "Progres pesanan kamu sudah masuk ke tahap 7. Finishing & packing.\n"
                . "Pesanan sedang dirapikan dan dikemas sebelum diserahkan ke pihak kurir pengiriman.",

            'shipping' => "Kode pemesanan : {$this->order_code}\n"
                . "Progres pesanan kamu sudah masuk ke tahap 8. Pengiriman.\n"
                . "Kurir : {$courier}\n"
                . "No. Resi : {$tracking}",

            'rejected' => "Kode pemesanan : {$this->order_code}\n"
                . "Mohon maaf, pengajuan pesanan custom jersey kamu BELUM DAPAT DISETUJUI (DITOLAK).\n"
                . 'Catatan Admin : ' . ($this->rejection_notes ?? $this->progress?->notes ?? '-') . "\n"
                . "Silakan hubungi kami atau ajukan ulang desain sesuai catatan di atas.",

            default => "Kode pemesanan : {$this->order_code}\n"
                . "Progres pesanan kamu saat ini : {$stageLabel}",
        };

        return "=========================================\n"
            . "Haloo {$name}!\n\n"
            . "{$body}\n\n"
            . "Terima Kasih !!!\n"
            . "=========================================";
    }

    public static function formatTerbilang(int|float $number): string
    {
        $number = (int) round(abs($number));
        if ($number === 0) {
            return 'Nol';
        }

        $words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        $convert = function (int $n) use (&$convert, $words): string {
            if ($n < 12) {
                return $words[$n];
            }
            if ($n < 20) {
                return $convert($n - 10) . ' Belas';
            }
            if ($n < 100) {
                return trim($convert(intdiv($n, 10)) . ' Puluh ' . $convert($n % 10));
            }
            if ($n < 200) {
                return trim('Seratus ' . $convert($n - 100));
            }
            if ($n < 1000) {
                return trim($convert(intdiv($n, 100)) . ' Ratus ' . $convert($n % 100));
            }
            if ($n < 2000) {
                return trim('Seribu ' . $convert($n - 1000));
            }
            if ($n < 1000000) {
                return trim($convert(intdiv($n, 1000)) . ' Ribu ' . $convert($n % 1000));
            }
            if ($n < 1000000000) {
                return trim($convert(intdiv($n, 1000000)) . ' Juta ' . $convert($n % 1000000));
            }

            return trim($convert(intdiv($n, 1000000000)) . ' Miliar ' . $convert($n % 1000000000));
        };

        return trim($convert($number)) . ' Rupiah';
    }
}
