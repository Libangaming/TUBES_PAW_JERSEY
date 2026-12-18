<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_custom_designs', function (Blueprint $table) {
            if (!Schema::hasColumn('order_custom_designs', 'base_color')) {
                $table->string('base_color', 20)->nullable();
            }
            if (!Schema::hasColumn('order_custom_designs', 'player_name')) {
                $table->string('player_name', 40)->nullable();
            }
            if (!Schema::hasColumn('order_custom_designs', 'player_number')) {
                $table->string('player_number', 10)->nullable();
            }
            if (!Schema::hasColumn('order_custom_designs', 'custom_size')) {
                $table->string('custom_size', 10)->nullable();
            }
        });
    }

    public function down(): void
    {
        // The preceding migration's down() copies these values back to orders before dropping the detail tables.
    }
};
