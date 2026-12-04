<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_method_stages', function (Blueprint $table) {
            $table->foreignId('procurement_stage_id')
                ->nullable()
                ->constrained('procurement_stages', 'id', 'pms_stage_fk')
                ->nullOnDelete();

            $table->index(['procurement_method_id', 'procurement_stage_id'], 'pms_method_stage_idx');
        });

        Schema::table('procurement_schedules', function (Blueprint $table) {
            $table->foreignId('procurement_stage_id')
                ->nullable()
                ->constrained('procurement_stages', 'id', 'ps_master_stage_fk')
                ->nullOnDelete();

            $table->index('procurement_stage_id', 'ps_master_stage_idx');
        });
    }

    public function down(): void
    {
        Schema::table('procurement_schedules', function (Blueprint $table) {
            $table->dropForeign('ps_master_stage_fk');
            $table->dropIndex('ps_master_stage_idx');
            $table->dropColumn('procurement_stage_id');
        });

        Schema::table('procurement_method_stages', function (Blueprint $table) {
            $table->dropForeign('pms_stage_fk');
            $table->dropIndex('pms_method_stage_idx');
            $table->dropColumn('procurement_stage_id');
        });
    }
};
