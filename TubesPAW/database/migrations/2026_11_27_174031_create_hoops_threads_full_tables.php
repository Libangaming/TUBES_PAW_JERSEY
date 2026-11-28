<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Update tabel users bawaan Laravel (lengkap dengan profile_photo_path)
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['customer', 'admin'])->default('customer')->after('email');
            }
            if (!Schema::hasColumn('users', 'whatsapp_number')) {
                $table->string('whatsapp_number', 20)->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('whatsapp_number');
            }
            if (!Schema::hasColumn('users', 'profile_photo_path')) {
                $table->string('profile_photo_path')->nullable()->after('address');
            }
        });

        // 1. Master Produk Toko (Ready Stock)
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->enum('category', ['Jerseys', 'Streetwear', 'Accessories'])->default('Jerseys');
            $table->decimal('price', 12, 2);
            $table->integer('stock')->default(20);
            $table->string('badge')->nullable();
            $table->string('color_hex', 20)->default('#800020');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 2. Master Template Custom Jersey
        Schema::create('custom_design_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('default_color')->default('#800020');
            $table->string('accent_color')->default('#E45742');
            $table->decimal('base_price', 12, 2)->default(425000);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 3. Tabel Transaksi Terpadu (Order Katalog & Custom Jersey)
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('order_type', ['regular', 'custom'])->default('regular');

            // Info Pengiriman & Kontak
            $table->string('recipient_name');
            $table->string('whatsapp_number', 20);
            $table->text('shipping_address');
            $table->string('city', 100);
            $table->decimal('shipping_cost', 12, 2)->default(0);

            // Khusus Custom Design (Nullable jika order regular)
            $table->foreignId('custom_design_template_id')->nullable()->constrained('custom_design_templates')->nullOnDelete();
            $table->string('sport', 30)->nullable();
            $table->string('jersey_type', 60)->nullable();
            $table->string('team_name', 60)->nullable();
            $table->string('base_color', 20)->nullable();
            $table->string('player_name', 40)->nullable();
            $table->string('player_number', 10)->nullable();
            $table->string('custom_size', 10)->nullable();
            $table->integer('custom_qty')->default(1);
            $table->string('uploaded_design_path')->nullable();
            $table->text('revision_notes')->nullable();
            $table->integer('revision_count')->default(0);

            // Pembayaran (QRIS / Transfer & Skema DP 50% / Lunas)
            $table->decimal('subtotal', 12, 2);
            $table->decimal('grand_total', 12, 2);
            $table->enum('payment_method', ['qris', 'transfer'])->default('qris');
            $table->enum('payment_scheme', ['full_payment', 'dp_50'])->default('full_payment');
            $table->enum('payment_status', ['unpaid', 'dp_verified', 'paid_in_full'])->default('unpaid');
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2)->default(0);
            $table->string('payment_proof_path')->nullable();
            $table->string('final_proof_path')->nullable();

            // Status Pengerjaan & Pengiriman
            $table->string('status', 40)->default('waiting_payment');
            $table->unsignedTinyInteger('production_progress')->default(0);
            $table->string('courier_name', 50)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->timestamps();
        });

        // 4. Detail Item Produk Reguler dalam Order
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('size', 10)->default('L');
            $table->integer('quantity');
            $table->decimal('price', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('custom_design_templates');
        Schema::dropIfExists('products');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'whatsapp_number', 'address', 'profile_photo_path']);
        });
    }
};