<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'custom_description')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->text('custom_description')->nullable()->after('custom_qty');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'custom_description')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('custom_description');
            });
        }
    }
};
