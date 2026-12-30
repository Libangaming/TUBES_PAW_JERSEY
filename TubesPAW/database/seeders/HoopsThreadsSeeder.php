<?php

namespace Database\Seeders;

use App\Models\CustomDesignTemplate;
use App\Models\Order;
use App\Models\OrderCheckout;
use App\Models\OrderCustomDesign;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderProgress;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class HoopsThreadsSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'owner@gmail.com'], [
            'name' => 'Pemilik Hoops & Threads',
            'password' => Hash::make('owner123'),
            'role' => 'owner',
            'whatsapp_number' => '081200001111',
            'address' => 'Jl. Telekomunikasi No. 1, Kab. Bandung',
        ]);

        User::updateOrCreate(['email' => 'admin@gmail.com'], [
            'name' => 'Staf Hoops & Threads',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'whatsapp_number' => '081234567890',
        ]);

        User::updateOrCreate(['email' => 'nabil@gmail.com'], [
            'name' => 'Nabil Aditya',
            'password' => Hash::make('nabil123'),
            'role' => 'customer',
            'whatsapp_number' => '081298765432',
            'address' => 'Jl. Telekomunikasi No. 1, Bojongsoang, Kab. Bandung',
        ]);

        $products = [
            [
                'sku' => 'HT-JRS-01',
                'name' => 'Crimson Court Pro Jersey',
                'category' => 'Jerseys',
                'price' => 385000,
                'stock' => 25,
                'badge' => 'BESTSELLER',
                'color_hex' => '#800020',
                'description' => 'Mesh breathable pro-cut basketball jersey dengan bordir premium dan panel samping klasik.',
                'number' => '23',
            ],
            [
                'sku' => 'HT-JRS-02',
                'name' => 'Terracotta Street Mesh Jersey',
                'category' => 'Jerseys',
                'price' => 365000,
                'stock' => 18,
                'badge' => 'NEW DROP',
                'color_hex' => '#AD3A05',
                'description' => 'Siluet klasik lapangan jalanan dengan trim kontras krem dan bahan quick-dry.',
                'number' => '07',
            ],
            [
                'sku' => 'HT-JRS-03',
                'name' => 'Midnight Varsity Practice Tank',
                'category' => 'Jerseys',
                'price' => 310000,
                'stock' => 30,
                'badge' => 'PRO GRADE',
                'color_hex' => '#141B41',
                'description' => 'Jersey latihan ringan cepat kering untuk sesi scrimmage harian dan turnamen kampus.',
                'number' => '11',
            ],
            [
                'sku' => 'HT-JRS-04',
                'name' => 'Emerald City Reversible Kit',
                'category' => 'Jerseys',
                'price' => 420000,
                'stock' => 15,
                'badge' => '2-IN-1',
                'color_hex' => '#14532D',
                'description' => 'Jersey bolak-balik dua sisi dengan jahitan flatlock anti-gesek dan sirkulasi udara maksimal.',
                'number' => '34',
            ],
            [
                'sku' => 'HT-JRS-05',
                'name' => 'Royal Blue Home Jersey',
                'category' => 'Jerseys',
                'price' => 395000,
                'stock' => 22,
                'badge' => 'NEW',
                'color_hex' => '#1D4ED8',
                'description' => 'Jersey kandang royal blue dengan grafis abstrak energi lapangan dan fabric quick-dry premium.',
                'number' => '08',
            ],
            [
                'sku' => 'HT-JRS-06',
                'name' => 'Sunset Fade All-Star Jersey',
                'category' => 'Jerseys',
                'price' => 450000,
                'stock' => 10,
                'badge' => 'ALL STAR',
                'color_hex' => '#D97706',
                'description' => 'Jersey edisi all-star bergradasi sunset dengan bordir trophy dan panel ventilasi ekstra.',
                'number' => '24',
            ],
            [
                'sku' => 'HT-STW-01',
                'name' => 'Culture Heavyweight Warmup Tee',
                'category' => 'Streetwear',
                'price' => 245000,
                'stock' => 40,
                'badge' => 'LIMITED',
                'color_hex' => '#212529',
                'description' => 'Kaos katun combed 24s boxy fit dengan sablon plastisol tebal untuk gaya kasual di luar lapangan.',
                'number' => 'H&T',
            ],
            [
                'sku' => 'HT-STW-02',
                'name' => 'Courtside Tunnel Fleece Hoodie',
                'category' => 'Streetwear',
                'price' => 495000,
                'stock' => 14,
                'badge' => 'HOT ITEM',
                'color_hex' => '#4A0E1C',
                'description' => 'Hoodie fleece 360gsm potongan oversized dengan bordir emblem Hoops & Threads di dada.',
                'number' => '99',
            ],
            [
                'sku' => 'HT-STW-03',
                'name' => 'Sandstone Tearaway Warmup Pants',
                'category' => 'Streetwear',
                'price' => 390000,
                'stock' => 20,
                'badge' => null,
                'color_hex' => '#6B4A50',
                'description' => 'Celana pemanasan kancing samping penuh ala NBA tunnel fit dengan saku resleting.',
                'number' => '01',
            ],
            [
                'sku' => 'HT-STW-04',
                'name' => 'Courtside Varsity Zip Jacket',
                'category' => 'Streetwear',
                'price' => 575000,
                'stock' => 13,
                'badge' => 'LIMITED',
                'color_hex' => '#111827',
                'description' => 'Jaket varsity ringan kombinasi kain kanvas dan rib knit dengan patch emblem bordir.',
                'number' => 'HT',
            ],
            [
                'sku' => 'HT-ACC-01',
                'name' => 'H&T Pro Grip Crew Socks',
                'category' => 'Accessories',
                'price' => 95000,
                'stock' => 50,
                'badge' => 'BESTSELLER',
                'color_hex' => '#E45742',
                'description' => 'Kaos kaki basket bantalan tebal anti-slip dengan dukungan arch support.',
                'number' => 'PRO',
            ],
            [
                'sku' => 'HT-ACC-02',
                'name' => 'Courtside Gym Duffel Bag',
                'category' => 'Accessories',
                'price' => 345000,
                'stock' => 12,
                'badge' => 'NEW DROP',
                'color_hex' => '#2B1B1E',
                'description' => 'Tas olahraga anti-air 35L dengan kompartemen khusus sepatu basket dan bola.',
                'number' => '35L',
            ],
            [
                'sku' => 'HT-ACC-03',
                'name' => 'Legacy Performance Headband',
                'category' => 'Accessories',
                'price' => 85000,
                'stock' => 35,
                'badge' => 'NEW',
                'color_hex' => '#F8FAFC',
                'description' => 'Headband elastis menyerap keringat dengan jaring breathable untuk latihan intensitas tinggi.',
                'number' => 'H&T',
            ],
            [
                'sku' => 'HT-ACC-04',
                'name' => 'Courtside Basketball Bottle',
                'category' => 'Accessories',
                'price' => 125000,
                'stock' => 28,
                'badge' => null,
                'color_hex' => '#475569',
                'description' => 'Botol olahraga 750ml BPA-free anti-tumpah dengan skala pengukuran dan grip silikon.',
                'number' => '750',
            ],
        ];

        foreach ($products as $p) {
            $number = $p['number'];
            unset($p['number']);

            $svgPath = 'products/' . strtolower($p['sku']) . '.svg';
            $svg = $this->generateProductSvg($p['name'], $p['category'], $p['color_hex'], $number, $p['sku']);
            Storage::disk('public')->put($svgPath, $svg);

            $p['image_path'] = $svgPath;
            Product::updateOrCreate(['sku' => $p['sku']], $p);
        }

        $templates = [
            [
                'code' => 'TPL-A',
                'name' => 'Classic Court - Short Sleeve',
                'sleeve_type' => 'Short Sleeve',
                'fit_type' => 'Regular Fit',
                'default_color' => '#800020',
                'accent_color' => '#E45742',
                'base_price' => 425000,
                'description' => 'Side panel stripe klasik lengan pendek dengan potongan Regular Fit.',
            ],
            [
                'code' => 'TPL-B',
                'name' => 'Classic Court - Long Sleeve',
                'sleeve_type' => 'Long Sleeve',
                'fit_type' => 'Regular Fit',
                'default_color' => '#141B41',
                'accent_color' => '#AD3A05',
                'base_price' => 455000,
                'description' => 'Paket klasik lengan panjang dengan manset rib rapi dan potongan Regular Fit.',
            ],
            [
                'code' => 'TPL-C',
                'name' => 'Pro Varsity - Sleeveless',
                'sleeve_type' => 'Sleeveless',
                'fit_type' => 'Regular Fit',
                'default_color' => '#AD3A05',
                'accent_color' => '#800020',
                'base_price' => 415000,
                'description' => 'Jersey basket tanpa lengan ala liga kampus dengan potongan Regular Fit.',
            ],
            [
                'code' => 'TPL-D',
                'name' => 'Pro Varsity - Short Sleeve',
                'sleeve_type' => 'Short Sleeve',
                'fit_type' => 'Loose Fit / Oversize',
                'default_color' => '#14532D',
                'accent_color' => '#F3E6D5',
                'base_price' => 445000,
                'description' => 'Potongan bahu kontras lengan pendek dengan siluet Loose Fit / Oversize.',
            ],
            [
                'code' => 'TPL-E',
                'name' => 'Street Culture - Long Sleeve',
                'sleeve_type' => 'Long Sleeve',
                'fit_type' => 'Loose Fit / Oversize',
                'default_color' => '#212529',
                'accent_color' => '#E45742',
                'base_price' => 475000,
                'description' => 'Gaya streetwear lengan panjang dengan potongan Loose Fit / Oversize.',
            ],
            [
                'code' => 'TPL-F',
                'name' => 'Street Culture - Sleeveless',
                'sleeve_type' => 'Sleeveless',
                'fit_type' => 'Loose Fit / Oversize',
                'default_color' => '#4A0E1C',
                'accent_color' => '#AD3A05',
                'base_price' => 435000,
                'description' => 'Desain minimalis tanpa lengan dengan potongan Loose Fit / Oversize.',
            ],
        ];
        foreach ($templates as $t) CustomDesignTemplate::updateOrCreate(['code' => $t['code']], $t);

        $this->seedDemoOrders();
    }

    private function seedDemoOrders(): void
    {
        $nabil = User::where('email', 'nabil@gmail.com')->first();
        $budi = User::updateOrCreate(['email' => 'budi@gmail.com'], [
            'name' => 'Budi Santoso',
            'password' => Hash::make('budi123'),
            'role' => 'customer',
            'whatsapp_number' => '081311223344',
            'address' => 'Jl. Buah Batu No. 45, Kota Bandung',
        ]);
        $sinta = User::updateOrCreate(['email' => 'sinta@gmail.com'], [
            'name' => 'Sinta Maharani',
            'password' => Hash::make('sinta123'),
            'role' => 'customer',
            'whatsapp_number' => '081522334455',
            'address' => 'Jl. Dago Pakar Barat No. 12, Kab. Bandung',
        ]);

        if (!$nabil) {
            return;
        }

        $products = Product::all()->keyBy('sku');
        $templates = CustomDesignTemplate::all()->keyBy('code');

        $regularDemoOrders = [
            [
                'order_code' => 'HTC-DEMO01',
                'user' => $nabil,
                'created_at' => Carbon::now()->subMonths(4)->setDay(12),
                'status' => 'completed',
                'payment_method' => 'qris',
                'payment_status' => 'paid_in_full',
                'stage_code' => 'pengiriman',
                'stage_label' => '8. Pengiriman (Selesai)',
                'stage_step' => 8,
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE2026000101',
                'items' => [
                    ['sku' => 'HT-JRS-01', 'size' => 'L', 'quantity' => 2],
                ],
            ],
            [
                'order_code' => 'HTC-DEMO02',
                'user' => $budi,
                'created_at' => Carbon::now()->subMonths(3)->setDay(18),
                'status' => 'completed',
                'payment_method' => 'transfer',
                'payment_status' => 'paid_in_full',
                'stage_code' => 'pengiriman',
                'stage_label' => '8. Pengiriman (Diterima)',
                'stage_step' => 8,
                'courier_name' => 'SICEPAT',
                'tracking_number' => 'SCP2026000202',
                'items' => [
                    ['sku' => 'HT-STW-02', 'size' => 'XL', 'quantity' => 1],
                    ['sku' => 'HT-ACC-01', 'size' => 'L', 'quantity' => 2],
                ],
            ],
            [
                'order_code' => 'HTC-DEMO03',
                'user' => $sinta,
                'created_at' => Carbon::now()->subMonths(1)->setDay(8),
                'status' => 'shipped',
                'payment_method' => 'qris',
                'payment_status' => 'paid_in_full',
                'stage_code' => 'pengiriman',
                'stage_label' => '8. Pengiriman',
                'stage_step' => 8,
                'courier_name' => 'J&T EXPRESS',
                'tracking_number' => 'JT2026000303',
                'items' => [
                    ['sku' => 'HT-STW-04', 'size' => 'M', 'quantity' => 1],
                ],
            ],
            [
                'order_code' => 'HTC-DEMO04',
                'user' => $nabil,
                'created_at' => Carbon::now()->subDays(4),
                'status' => 'ready_to_ship',
                'payment_method' => 'transfer',
                'payment_status' => 'paid_in_full',
                'stage_code' => 'finishing_packing',
                'stage_label' => '7. Finishing & packing',
                'stage_step' => 7,
                'courier_name' => null,
                'tracking_number' => null,
                'items' => [
                    ['sku' => 'HT-JRS-05', 'size' => 'L', 'quantity' => 1],
                    ['sku' => 'HT-ACC-02', 'size' => 'L', 'quantity' => 1],
                ],
            ],
        ];

        foreach ($regularDemoOrders as $data) {
            $orderItems = [];
            $subtotal = 0;
            foreach ($data['items'] as $entry) {
                $product = $products->get($entry['sku']);
                if (!$product) {
                    continue;
                }
                $lineTotal = (float) $product->price * $entry['quantity'];
                $subtotal += $lineTotal;
                $orderItems[] = [
                    'product_id' => $product->id,
                    'size' => $entry['size'],
                    'quantity' => $entry['quantity'],
                    'price' => $product->price,
                ];
            }

            if (empty($orderItems)) {
                continue;
            }

            $shipping = $subtotal >= 750000 ? 0 : 25000;
            $grandTotal = $subtotal + $shipping;
            $isPaid = $data['payment_status'] === 'paid_in_full';

            $order = Order::updateOrCreate(
                ['order_code' => $data['order_code']],
                [
                    'user_id' => $data['user']->id,
                    'order_type' => 'regular',
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shipping,
                    'grand_total' => $grandTotal,
                    'status' => $data['status'],
                ]
            );
            $order->forceFill([
                'created_at' => $data['created_at'],
                'updated_at' => $data['created_at'],
            ])->saveQuietly();

            OrderCheckout::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'recipient_name' => $data['user']->name,
                    'whatsapp_number' => $data['user']->whatsapp_number ?? '081234567890',
                    'shipping_address' => $data['user']->address ?? 'Bandung',
                    'shipping_region' => 'jawa_barat',
                    'shipping_is_outer_island' => false,
                    'shipping_surcharge' => 0,
                    'shipping_estimate' => '1-2 Hari Kerja',
                    'courier_name' => $data['courier_name'],
                    'tracking_number' => $data['tracking_number'],
                    'shipped_at' => $data['courier_name'] ? $data['created_at']->copy()->addDays(2) : null,
                ]
            );

            OrderPayment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'payment_method' => $data['payment_method'],
                    'payment_scheme' => 'full_payment',
                    'payment_status' => $data['payment_status'],
                    'paid_amount' => $isPaid ? $grandTotal : 0,
                    'remaining_amount' => $isPaid ? 0 : $grandTotal,
                    'paid_at' => $isPaid ? $data['created_at']->copy()->addHours(2) : null,
                ]
            );

            OrderProgress::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'stage_code' => $data['stage_code'],
                    'stage_label' => $data['stage_label'],
                    'stage_step' => $data['stage_step'],
                ]
            );

            OrderItem::where('order_id', $order->id)->delete();
            foreach ($orderItems as $item) {
                OrderItem::create(array_merge(['order_id' => $order->id], $item));
            }
        }

        $customDemoOrders = [
            [
                'order_code' => 'HTC-DEMO05',
                'user' => $nabil,
                'template_code' => 'TPL-A',
                'created_at' => Carbon::now()->subMonths(2)->setDay(15),
                'status' => 'completed',
                'team_name' => 'TELKOM BALLERS',
                'sport' => 'Basketball',
                'jersey_type' => 'Pro Game Jersey',
                'qty' => 12,
                'payment_method' => 'transfer',
                'payment_scheme' => 'dp_50',
                'payment_status' => 'paid_in_full',
                'stage_code' => 'pengiriman',
                'stage_label' => '8. Pengiriman (Selesai)',
                'stage_step' => 8,
                'courier_name' => 'JNE',
                'tracking_number' => 'JNE2026000505',
                'description' => 'Kerah V-neck krem dengan nomor punggung sablon emas.',
            ],
            [
                'order_code' => 'HTC-DEMO06',
                'user' => $budi,
                'template_code' => 'TPL-B',
                'created_at' => Carbon::now()->subMonths(1)->setDay(22),
                'status' => 'in_production',
                'team_name' => 'BUAH BATU HOOPS',
                'sport' => 'Basketball',
                'jersey_type' => 'Replica Jersey',
                'qty' => 10,
                'payment_method' => 'qris',
                'payment_scheme' => 'full_payment',
                'payment_status' => 'paid_in_full',
                'stage_code' => 'printing_sublimasi',
                'stage_label' => '3. Printing sublimasi',
                'stage_step' => 3,
                'courier_name' => null,
                'tracking_number' => null,
                'description' => 'Panel samping kombinasi navy dan oranye.',
            ],
            [
                'order_code' => 'HTC-DEMO07',
                'user' => $sinta,
                'template_code' => 'TPL-C',
                'created_at' => Carbon::now()->subDays(9),
                'status' => 'waiting_final_payment',
                'team_name' => 'DAGO TITANS',
                'sport' => 'Basketball',
                'jersey_type' => 'Pro Game Jersey',
                'qty' => 8,
                'payment_method' => 'transfer',
                'payment_scheme' => 'dp_50',
                'payment_status' => 'dp_verified',
                'stage_code' => 'finalisasi_desain_ukuran',
                'stage_label' => '2. Finalisasi desain & ukuran',
                'stage_step' => 2,
                'courier_name' => null,
                'tracking_number' => null,
                'description' => 'Tambahkan logo sponsor kecil di bahu kanan.',
            ],
            [
                'order_code' => 'HTC-DEMO08',
                'user' => $nabil,
                'template_code' => 'TPL-D',
                'created_at' => Carbon::now()->subDays(2),
                'status' => 'waiting_admin_approval',
                'team_name' => 'BOJONGSOANG FIVE',
                'sport' => 'Football',
                'jersey_type' => 'Training Jersey',
                'qty' => 6,
                'payment_method' => 'qris',
                'payment_scheme' => 'dp_50',
                'payment_status' => 'unpaid',
                'stage_code' => 'menunggu_approval',
                'stage_label' => 'Menunggu Approval Desain',
                'stage_step' => 0,
                'courier_name' => null,
                'tracking_number' => null,
                'description' => 'Potongan oversize dengan aksen garis putih tipis.',
            ],
        ];

        foreach ($customDemoOrders as $data) {
            $template = $templates->get($data['template_code']);
            if (!$template) {
                continue;
            }

            $subtotal = (float) $template->base_price * $data['qty'];
            $shipping = $subtotal >= 750000 ? 0 : 25000;
            $grandTotal = $subtotal + $shipping;

            $paidAmount = match ($data['payment_status']) {
                'paid_in_full' => $grandTotal,
                'dp_verified' => $grandTotal * 0.5,
                default => 0,
            };
            $remainingAmount = match ($data['payment_status']) {
                'paid_in_full' => 0,
                'dp_verified' => $grandTotal - $paidAmount,
                default => $data['payment_scheme'] === 'dp_50' ? ($grandTotal * 0.5) : $grandTotal,
            };

            $order = Order::updateOrCreate(
                ['order_code' => $data['order_code']],
                [
                    'user_id' => $data['user']->id,
                    'order_type' => 'custom',
                    'subtotal' => $subtotal,
                    'shipping_cost' => $shipping,
                    'grand_total' => $grandTotal,
                    'status' => $data['status'],
                ]
            );
            $order->forceFill([
                'created_at' => $data['created_at'],
                'updated_at' => $data['created_at'],
            ])->saveQuietly();

            OrderCheckout::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'recipient_name' => $data['user']->name,
                    'whatsapp_number' => $data['user']->whatsapp_number ?? '081234567890',
                    'shipping_address' => $data['user']->address ?? 'Bandung',
                    'shipping_region' => 'jawa_barat',
                    'shipping_is_outer_island' => false,
                    'shipping_surcharge' => 0,
                    'shipping_estimate' => '1-2 Hari Kerja',
                    'courier_name' => $data['courier_name'],
                    'tracking_number' => $data['tracking_number'],
                    'shipped_at' => $data['courier_name'] ? $data['created_at']->copy()->addDays(5) : null,
                ]
            );

            OrderPayment::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'payment_method' => $data['payment_method'],
                    'payment_scheme' => $data['payment_scheme'],
                    'payment_status' => $data['payment_status'],
                    'paid_amount' => $paidAmount,
                    'remaining_amount' => $remainingAmount,
                    'paid_at' => $data['payment_status'] === 'paid_in_full' ? $data['created_at']->copy()->addDays(1) : null,
                ]
            );

            OrderProgress::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'stage_code' => $data['stage_code'],
                    'stage_label' => $data['stage_label'],
                    'stage_step' => $data['stage_step'],
                    'sample_confirmed_at' => $data['stage_step'] >= 1 ? $data['created_at']->copy()->addDays(1) : null,
                ]
            );

            OrderCustomDesign::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'custom_design_template_id' => $template->id,
                    'sport' => $data['sport'],
                    'jersey_type' => $data['jersey_type'],
                    'sleeve_type' => $template->sleeve_type,
                    'fit_type' => $template->fit_type,
                    'team_name' => $data['team_name'],
                    'custom_qty' => $data['qty'],
                    'custom_description' => $data['description'],
                ]
            );
        }
    }

    private function generateProductSvg(string $name, string $category, string $color, string $label, string $sku): string
    {
        $shortCategory = strtoupper($category);
        $safeSku = htmlspecialchars($sku, ENT_QUOTES, 'UTF-8');
        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 600" width="600" height="600">
  <defs>
    <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#F3E6D5"/>
      <stop offset="100%" stop-color="#FFF9F2"/>
    </linearGradient>
    <linearGradient id="itemGrad" x1="0%" y1="0%" x2="0%" y2="100%">
      <stop offset="0%" stop-color="{$color}"/>
      <stop offset="100%" stop-color="#1E0A0E"/>
    </linearGradient>
  </defs>
  <rect width="600" height="600" fill="url(#bgGrad)"/>
  <circle cx="300" cy="295" r="195" fill="{$color}" opacity="0.1"/>
  <path d="M185,120 L245,120 Q300,170 355,120 L415,120 L450,235 L420,255 L420,485 L180,485 L180,255 L150,235 Z"
        fill="url(#itemGrad)" stroke="#2B1B1E" stroke-width="4"/>
  <rect x="180" y="255" width="18" height="230" fill="#E45742" opacity="0.88"/>
  <rect x="402" y="255" width="18" height="230" fill="#E45742" opacity="0.88"/>
  <path d="M245,120 Q300,178 355,120" fill="none" stroke="#FFF9F2" stroke-width="7"/>
  <text x="300" y="242" text-anchor="middle" fill="#FFF9F2" font-family="Arial, sans-serif" font-size="22" font-weight="700" letter-spacing="3">HOOPS &amp; THREADS</text>
  <text x="300" y="348" text-anchor="middle" fill="#FFF9F2" font-family="Arial, sans-serif" font-size="96" font-weight="800">{$safeLabel}</text>
  <text x="300" y="445" text-anchor="middle" fill="#F3E6D5" font-family="Arial, sans-serif" font-size="16" font-weight="600" letter-spacing="3">{$shortCategory} • {$safeSku}</text>
</svg>
SVG;
    }
}
