<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'rejection_notes')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->text('rejection_notes')->nullable()->after('status');
            });
        }

        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'is_active')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('stock');
            });
        }

        if (Schema::hasTable('order_checkouts')) {
            Schema::table('order_checkouts', function (Blueprint $table) {
                if (!Schema::hasColumn('order_checkouts', 'shipping_region')) {
                    $table->string('shipping_region', 40)->default('jawa_lainnya')->after('shipping_address');
                }
                if (!Schema::hasColumn('order_checkouts', 'shipping_is_outer_island')) {
                    $table->boolean('shipping_is_outer_island')->default(false)->after('shipping_region');
                }
                if (!Schema::hasColumn('order_checkouts', 'shipping_surcharge')) {
                    $table->decimal('shipping_surcharge', 12, 2)->default(0)->after('shipping_is_outer_island');
                }
                if (!Schema::hasColumn('order_checkouts', 'shipping_estimate')) {
                    $table->string('shipping_estimate', 60)->nullable()->after('shipping_surcharge');
                }
            });
        }

        if (!Schema::hasTable('admin_activity_logs')) {
            Schema::create('admin_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('actor_name', 120);
                $table->string('actor_role', 20);
                $table->string('action', 60);
                $table->string('module', 40);
                $table->string('target_type', 60)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('target_label', 120)->nullable();
                $table->text('description');
                $table->json('metadata')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index('created_at');
                $table->index(['user_id', 'created_at']);
                $table->index('module');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('admin_activity_logs')) {
            Schema::dropIfExists('admin_activity_logs');
        }

        if (Schema::hasTable('order_checkouts')) {
            $columns = array_values(array_filter([
                'shipping_estimate',
                'shipping_surcharge',
                'shipping_is_outer_island',
                'shipping_region',
            ], fn (string $col) => Schema::hasColumn('order_checkouts', $col)));

            if (!empty($columns)) {
                Schema::table('order_checkouts', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'is_active')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'rejection_notes')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('rejection_notes');
            });
        }
    }
};
