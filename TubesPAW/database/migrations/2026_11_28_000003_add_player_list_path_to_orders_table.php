<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'player_list_path')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('player_list_path')->nullable()->after('uploaded_design_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'player_list_path')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('player_list_path');
            });
        }
    }
};
