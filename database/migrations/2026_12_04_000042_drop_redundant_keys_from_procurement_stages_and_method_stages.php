<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_stages', function (Blueprint $table) {
            $table->dropColumn('page_key');
        });

        Schema::table('procurement_method_stages', function (Blueprint $table) {
            $table->dropColumn(['page_key', 'process_key']);
        });
    }

    public function down(): void
    {
        Schema::table('procurement_stages', function (Blueprint $table) {
            $table->string('page_key', 100)->nullable();
        });

        Schema::table('procurement_method_stages', function (Blueprint $table) {
            $table->string('page_key', 100)->nullable();
            $table->string('process_key', 100)->nullable();
        });
    }
};
