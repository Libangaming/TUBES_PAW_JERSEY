<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('custom_design_templates', 'sleeve_type')) {
            Schema::table('custom_design_templates', function (Blueprint $table) {
                $table->string('sleeve_type', 40)->default('Short Sleeve')->after('name');
                $table->string('fit_type', 40)->default('Regular Fit')->after('sleeve_type');
            });
        }

        if (!Schema::hasTable('order_checkouts')) {
            Schema::create('order_checkouts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('recipient_name');
                $table->string('whatsapp_number', 20);
                $table->text('shipping_address');
                $table->string('courier_name', 50)->nullable();
                $table->string('tracking_number', 100)->nullable();
                $table->timestamp('shipped_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('order_payments')) {
            Schema::create('order_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
                $table->enum('payment_method', ['qris', 'transfer'])->default('qris');
                $table->enum('payment_scheme', ['full_payment', 'dp_50'])->default('full_payment');
                $table->enum('payment_status', ['unpaid', 'dp_verified', 'paid_in_full'])->default('unpaid');
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->decimal('remaining_amount', 12, 2)->default(0);
                $table->string('payment_proof_path')->nullable();
                $table->string('final_proof_path')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('order_progresses')) {
            Schema::create('order_progresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('stage_code', 50)->default('menunggu_pembayaran');
                $table->string('stage_label', 100)->default('Menunggu Pembayaran');
                $table->unsignedTinyInteger('stage_step')->default(0);
                $table->timestamp('sample_confirmed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('order_custom_designs')) {
            Schema::create('order_custom_designs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('custom_design_template_id')->nullable()->constrained('custom_design_templates')->nullOnDelete();
                $table->string('sport', 30)->nullable();
                $table->string('jersey_type', 100)->nullable();
                $table->string('sleeve_type', 40)->nullable();
                $table->string('fit_type', 40)->nullable();
                $table->string('team_name', 60)->nullable();
                $table->string('base_color', 20)->nullable();
                $table->string('player_name', 40)->nullable();
                $table->string('player_number', 10)->nullable();
                $table->string('custom_size', 10)->nullable();
                $table->integer('custom_qty')->default(1);
                $table->text('custom_description')->nullable();
                $table->string('uploaded_design_path')->nullable();
                $table->string('player_list_path')->nullable();
                $table->text('revision_notes')->nullable();
                $table->integer('revision_count')->default(0);
                $table->timestamps();
            });
        }

        // Migrasi data order yang sudah ada sebelum kolom dipindahkan
        if (Schema::hasColumn('orders', 'recipient_name')) {
            $existingOrders = DB::table('orders')->get();
            foreach ($existingOrders as $order) {
                DB::table('order_checkouts')->updateOrInsert(
                    ['order_id' => $order->id],
                    [
                        'recipient_name' => $order->recipient_name,
                        'whatsapp_number' => $order->whatsapp_number,
                        'shipping_address' => $order->shipping_address,
                        'courier_name' => $order->courier_name,
                        'tracking_number' => $order->tracking_number,
                        'shipped_at' => in_array($order->status, ['shipped', 'completed'], true) ? $order->updated_at : null,
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                    ]
                );

                DB::table('order_payments')->updateOrInsert(
                    ['order_id' => $order->id],
                    [
                        'payment_method' => $order->payment_method ?? 'qris',
                        'payment_scheme' => $order->payment_scheme ?? 'full_payment',
                        'payment_status' => $order->payment_status ?? 'unpaid',
                        'paid_amount' => $order->paid_amount ?? 0,
                        'remaining_amount' => $order->remaining_amount ?? 0,
                        'payment_proof_path' => $order->payment_proof_path,
                        'final_proof_path' => $order->final_proof_path,
                        'paid_at' => ($order->payment_status ?? 'unpaid') === 'paid_in_full' ? $order->updated_at : null,
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                    ]
                );

                $stage = $this->mapLegacyProgressToStage(
                    (string) ($order->status ?? 'waiting_payment'),
                    (int) ($order->production_progress ?? 0)
                );

                DB::table('order_progresses')->updateOrInsert(
                    ['order_id' => $order->id],
                    [
                        'stage_code' => $stage['code'],
                        'stage_label' => $stage['label'],
                        'stage_step' => $stage['step'],
                        'created_at' => $order->created_at,
                        'updated_at' => $order->updated_at,
                    ]
                );

                if (($order->order_type ?? 'regular') === 'custom') {
                    DB::table('order_custom_designs')->updateOrInsert(
                        ['order_id' => $order->id],
                        [
                            'custom_design_template_id' => $order->custom_design_template_id,
                            'sport' => $order->sport,
                            'jersey_type' => $order->jersey_type,
                            'base_color' => $order->base_color,
                            'player_name' => $order->player_name,
                            'player_number' => $order->player_number,
                            'custom_size' => $order->custom_size,
                            'team_name' => $order->team_name,
                            'custom_qty' => $order->custom_qty ?? 1,
                            'custom_description' => $order->custom_description ?? null,
                            'uploaded_design_path' => $order->uploaded_design_path,
                            'player_list_path' => $order->player_list_path ?? null,
                            'revision_notes' => $order->revision_notes,
                            'revision_count' => $order->revision_count ?? 0,
                            'created_at' => $order->created_at,
                            'updated_at' => $order->updated_at,
                        ]
                    );
                }
            }

            if (Schema::hasColumn('orders', 'custom_design_template_id')) {
                $foreignKeys = collect(Schema::getForeignKeys('orders'))
                    ->pluck('columns')
                    ->flatten()
                    ->all();

                if (in_array('custom_design_template_id', $foreignKeys, true)) {
                    Schema::table('orders', function (Blueprint $table) {
                        $table->dropForeign(['custom_design_template_id']);
                    });
                }
            }

            $columnsToDrop = array_values(array_filter([
                'recipient_name',
                'whatsapp_number',
                'shipping_address',
                'city',
                'custom_design_template_id',
                'sport',
                'jersey_type',
                'team_name',
                'base_color',
                'player_name',
                'player_number',
                'custom_size',
                'custom_qty',
                'custom_description',
                'uploaded_design_path',
                'player_list_path',
                'revision_notes',
                'revision_count',
                'payment_method',
                'payment_scheme',
                'payment_status',
                'paid_amount',
                'remaining_amount',
                'payment_proof_path',
                'final_proof_path',
                'production_progress',
                'courier_name',
                'tracking_number',
            ], fn (string $col) => Schema::hasColumn('orders', $col)));

            if (!empty($columnsToDrop)) {
                Schema::table('orders', function (Blueprint $table) use ($columnsToDrop) {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }

    public function down(): void
    {
        $checkouts = Schema::hasTable('order_checkouts') ? DB::table('order_checkouts')->get() : collect();
        $payments = Schema::hasTable('order_payments') ? DB::table('order_payments')->get() : collect();
        $progresses = Schema::hasTable('order_progresses') ? DB::table('order_progresses')->get() : collect();
        $customDesigns = Schema::hasTable('order_custom_designs') ? DB::table('order_custom_designs')->get() : collect();

        if (!Schema::hasColumn('orders', 'recipient_name')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('recipient_name')->nullable()->after('order_type');
                $table->string('whatsapp_number', 20)->nullable()->after('recipient_name');
                $table->text('shipping_address')->nullable()->after('whatsapp_number');
                $table->foreignId('custom_design_template_id')->nullable()->constrained('custom_design_templates')->nullOnDelete();
                $table->string('sport', 30)->nullable();
                $table->string('jersey_type', 100)->nullable();
                $table->string('team_name', 60)->nullable();
                $table->string('base_color', 20)->nullable();
                $table->string('player_name', 40)->nullable();
                $table->string('player_number', 10)->nullable();
                $table->string('custom_size', 10)->nullable();
                $table->integer('custom_qty')->default(1);
                $table->text('custom_description')->nullable();
                $table->string('uploaded_design_path')->nullable();
                $table->string('player_list_path')->nullable();
                $table->text('revision_notes')->nullable();
                $table->integer('revision_count')->default(0);
                $table->enum('payment_method', ['qris', 'transfer'])->default('qris');
                $table->enum('payment_scheme', ['full_payment', 'dp_50'])->default('full_payment');
                $table->enum('payment_status', ['unpaid', 'dp_verified', 'paid_in_full'])->default('unpaid');
                $table->decimal('paid_amount', 12, 2)->default(0);
                $table->decimal('remaining_amount', 12, 2)->default(0);
                $table->string('payment_proof_path')->nullable();
                $table->string('final_proof_path')->nullable();
                $table->unsignedTinyInteger('production_progress')->default(0);
                $table->string('courier_name', 50)->nullable();
                $table->string('tracking_number', 100)->nullable();
            });
        }

        foreach ($checkouts as $checkout) {
            DB::table('orders')->where('id', $checkout->order_id)->update([
                'recipient_name' => $checkout->recipient_name,
                'whatsapp_number' => $checkout->whatsapp_number,
                'shipping_address' => $checkout->shipping_address,
                'courier_name' => $checkout->courier_name,
                'tracking_number' => $checkout->tracking_number,
            ]);
        }

        foreach ($payments as $payment) {
            DB::table('orders')->where('id', $payment->order_id)->update([
                'payment_method' => $payment->payment_method,
                'payment_scheme' => $payment->payment_scheme,
                'payment_status' => $payment->payment_status,
                'paid_amount' => $payment->paid_amount,
                'remaining_amount' => $payment->remaining_amount,
                'payment_proof_path' => $payment->payment_proof_path,
                'final_proof_path' => $payment->final_proof_path,
            ]);
        }

        foreach ($progresses as $progress) {
            $legacyProgress = $progress->stage_step >= 7
                ? 100
                : ($progress->stage_step >= 2
                    ? 50
                    : ($progress->stage_step >= 1 || $progress->stage_code === 'buat_sampel' ? 10 : 0));
            DB::table('orders')->where('id', $progress->order_id)->update([
                'production_progress' => $legacyProgress,
            ]);
        }

        foreach ($customDesigns as $customDesign) {
            DB::table('orders')->where('id', $customDesign->order_id)->update([
                'custom_design_template_id' => $customDesign->custom_design_template_id,
                'sport' => $customDesign->sport,
                'jersey_type' => $customDesign->jersey_type,
                'team_name' => $customDesign->team_name,
                'base_color' => $customDesign->base_color,
                'player_name' => $customDesign->player_name,
                'player_number' => $customDesign->player_number,
                'custom_size' => $customDesign->custom_size,
                'custom_qty' => $customDesign->custom_qty,
                'custom_description' => $customDesign->custom_description,
                'uploaded_design_path' => $customDesign->uploaded_design_path,
                'player_list_path' => $customDesign->player_list_path,
                'revision_notes' => $customDesign->revision_notes,
                'revision_count' => $customDesign->revision_count,
            ]);
        }

        Schema::dropIfExists('order_custom_designs');
        Schema::dropIfExists('order_progresses');
        Schema::dropIfExists('order_payments');
        Schema::dropIfExists('order_checkouts');

        if (Schema::hasColumn('custom_design_templates', 'sleeve_type')) {
            Schema::table('custom_design_templates', function (Blueprint $table) {
                $table->dropColumn(['sleeve_type', 'fit_type']);
            });
        }
    }

    private function mapLegacyProgressToStage(string $status, int $legacyProgress): array
    {
        return match (true) {
            in_array($status, ['waiting_admin_approval', 'revision_requested'], true) => [
                'code' => 'menunggu_approval',
                'label' => 'Menunggu Approval Desain',
                'step' => 0,
            ],
            $status === 'rejected' => [
                'code' => 'ditolak',
                'label' => 'Pesanan Ditolak',
                'step' => 0,
            ],
            $status === 'waiting_payment' => [
                'code' => 'menunggu_pembayaran',
                'label' => 'Menunggu Pembayaran',
                'step' => 0,
            ],
            in_array($status, ['shipped', 'completed'], true) => [
                'code' => 'pengiriman',
                'label' => 'Pengiriman',
                'step' => 8,
            ],
            $status === 'ready_to_ship' || $legacyProgress >= 100 => [
                'code' => 'finishing_packing',
                'label' => 'Finishing & packing',
                'step' => 7,
            ],
            $status === 'waiting_final_payment' || $legacyProgress >= 50 => [
                'code' => 'finalisasi_desain_ukuran',
                'label' => 'Finalisasi desain & ukuran',
                'step' => 2,
            ],
            $legacyProgress >= 10 => [
                'code' => 'buat_sampel',
                'label' => 'Pembuatan Sampel',
                'step' => 0,
            ],
            default => [
                'code' => 'menunggu_pembayaran',
                'label' => 'Menunggu Pembayaran',
                'step' => 0,
            ],
        };
    }
};
