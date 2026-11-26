<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Update tabel users bawaan Laravel
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['customer', 'admin'])->default('customer')->after('email');
            }
            if (!Schema::hasColumn('users', 'whatsapp_number')) {
                $table->string('whatsapp_number', 20)->nullable()->after('role');
            }
        });

        // 1. Tabel Template Desain Toko
        Schema::create('custom_design_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('default_color')->default('#800020');
            $table->string('accent_color')->default('#AD3A05');
            $table->decimal('base_price', 12, 2)->default(425000);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 2. Tabel Pengajuan Custom Design Pelanggan
        Schema::create('custom_designs', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_whatsapp', 20);
            $table->foreignId('custom_design_template_id')->nullable()->constrained('custom_design_templates')->nullOnDelete();

            // Spesifikasi Jersey
            $table->enum('sport', ['Football', 'Basketball', 'Other'])->default('Basketball');
            $table->string('jersey_type');
            $table->string('team_name');
            $table->string('base_color', 20)->default('#800020');
            $table->string('player_name');
            $table->string('player_number', 5);
            $table->string('uploaded_design_path')->nullable();

            // Detail Order
            $table->enum('size', ['S', 'M', 'L', 'XL', 'XXL'])->default('L');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('fit')->default('Unisex');
            $table->text('additional_notes')->nullable();

            // Harga & Pembayaran (DP 50% / Lunas)
            $table->decimal('unit_price', 12, 2)->default(425000);
            $table->decimal('estimated_total', 12, 2);
            $table->enum('payment_scheme', ['dp_50', 'full_payment'])->nullable();
            $table->enum('payment_status', ['unpaid', 'dp_verified', 'paid_in_full'])->default('unpaid');
            $table->decimal('dp_amount', 12, 2)->default(0);
            $table->decimal('remaining_amount', 12, 2)->default(0);
            $table->string('dp_proof_path')->nullable();
            $table->string('final_proof_path')->nullable();

            // Status Approval, Progres Produksi & Pengiriman
            $table->string('status', 40)->default('waiting_admin_approval');
            $table->text('revision_notes')->nullable();
            $table->unsignedInteger('revision_count')->default(0);
            $table->unsignedTinyInteger('production_progress')->default(0);
            $table->string('courier_name', 50)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_designs');
        Schema::dropIfExists('custom_design_templates');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'whatsapp_number']);
        });
    }
};