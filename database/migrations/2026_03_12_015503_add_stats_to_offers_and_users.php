<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('offreetservice', function (Blueprint $table) {
            $table->unsignedBigInteger('click_count')->default(0)->after('prix');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('scan_count')->default(0)->after('photo_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('offreetservice', function (Blueprint $table) {
            $table->dropColumn('click_count');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('scan_count');
        });
    }
};
