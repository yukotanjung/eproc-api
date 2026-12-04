<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procurement_stages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80);
            $table->string('name', 150);
            $table->string('process_key', 100);
            $table->string('page_key', 100);
            $table->unsignedSmallInteger('default_duration_days')->default(1);
            // calendar | working_day
            $table->string('default_day_type', 20)->default('working_day');
            $table->boolean('default_requires_file')->default(false);
            $table->boolean('default_is_public')->default(true);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('code', 'pstage_code_idx');
            $table->index('process_key', 'pstage_process_key_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurement_stages');
    }
};
