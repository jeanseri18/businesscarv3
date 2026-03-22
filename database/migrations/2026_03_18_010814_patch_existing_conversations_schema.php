<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('conversations')) {
            Schema::table('conversations', function (Blueprint $table) {
                if (!Schema::hasColumn('conversations', 'type')) {
                    $table->string('type')->default('direct')->after('id');
                }
                if (!Schema::hasColumn('conversations', 'user_one_id')) {
                    $table->unsignedBigInteger('user_one_id')->nullable()->after('type');
                }
                if (!Schema::hasColumn('conversations', 'user_two_id')) {
                    $table->unsignedBigInteger('user_two_id')->nullable()->after('user_one_id');
                }
                if (!Schema::hasColumn('conversations', 'created_by')) {
                    $table->unsignedBigInteger('created_by')->nullable()->after('user_two_id');
                }
            });

            DB::table('conversations')->whereNull('type')->update(['type' => 'direct']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('conversations')) {
            Schema::table('conversations', function (Blueprint $table) {
                if (Schema::hasColumn('conversations', 'created_by')) {
                    $table->dropColumn('created_by');
                }
                if (Schema::hasColumn('conversations', 'user_two_id')) {
                    $table->dropColumn('user_two_id');
                }
                if (Schema::hasColumn('conversations', 'user_one_id')) {
                    $table->dropColumn('user_one_id');
                }
                if (Schema::hasColumn('conversations', 'type')) {
                    $table->dropColumn('type');
                }
            });
        }
    }
};
