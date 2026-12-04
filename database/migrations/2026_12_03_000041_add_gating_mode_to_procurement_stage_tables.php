<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_stages', function (Blueprint $table) {
            $table->string('default_gating_mode', 30)->default('none');
        });

        Schema::table('procurement_method_stages', function (Blueprint $table) {
            $table->string('gating_mode', 30)->default('none');
        });

        Schema::table('procurement_schedules', function (Blueprint $table) {
            $table->string('gating_mode', 30)->default('none');
        });
    }

    public function down(): void
    {
        Schema::table('procurement_schedules', function (Blueprint $table) {
            $table->dropColumn('gating_mode');
        });

        Schema::table('procurement_method_stages', function (Blueprint $table) {
            $table->dropColumn('gating_mode');
        });

        Schema::table('procurement_stages', function (Blueprint $table) {
            $table->dropColumn('default_gating_mode');
        });
    }
};
