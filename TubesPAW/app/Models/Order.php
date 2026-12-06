<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const PRODUCTION_STAGES = [
        'buat_sampel' => ['step' => 0, 'label' => 'Pembuatan Sampel', 'short' => 'Pembuatan Sampel'],
        'sampel_disetujui' => ['step' => 1, 'label' => '1. Sampel disetujui', 'short' => 'Sampel disetujui'],
        'finalisasi_desain_ukuran' => ['step' => 2, 'label' => '2. Finalisasi desain & ukuran', 'short' => 'Finalisasi desain & ukuran'],
        'printing_sublimasi' => ['step' => 3, 'label' => '3. Printing sublimasi', 'short' => 'Printing sublimasi'],
        'cutting' => ['step' => 4, 'label' => '4. Cutting (pemotongan)', 'short' => 'Cutting (pemotongan)'],
        'sewing' => ['step' => 5, 'label' => '5. Sewing (penjahitan)', 'short' => 'Sewing (penjahitan)'],
        'qc' => ['step' => 6, 'label' => '6. QC', 'short' => 'QC'],
        'finishing_packing' => ['step' => 7, 'label' => '7. Finishing & packing', 'short' => 'Finishing & packing'],
        'pengiriman' => ['step' => 8, 'label' => '8. Pengiriman', 'short' => 'Pengiriman'],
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
    ];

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
