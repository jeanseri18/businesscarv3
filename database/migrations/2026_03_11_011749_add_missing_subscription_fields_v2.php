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
        Schema::table('subscription_forms', function (Blueprint $table) {
            // Champs Junior
            $table->string('parent_name')->nullable()->after('first_name');
            
            // Champs Manager
            $table->text('professional_objectives')->nullable()->after('cni_photocopy_path');
            $table->text('managerial_experience')->nullable()->after('professional_objectives');
            $table->string('region')->nullable()->after('managerial_experience');
            $table->string('department')->nullable()->after('region');
            $table->string('commune')->nullable()->after('department');
            $table->string('sub_prefecture')->nullable()->after('commune');
            $table->string('remuneration_level')->nullable()->after('sub_prefecture');

            // Champs Entreprise (Compléments)
            $table->string('rccm_number')->nullable()->after('remuneration_level');
            $table->string('dfe_number')->nullable()->after('rccm_number');
            $table->string('legal_form')->nullable()->after('dfe_number');
            $table->decimal('capital', 15, 2)->nullable()->after('legal_form');
            $table->string('legal_representative_name')->nullable()->after('capital');
            $table->string('legal_representative_quality')->nullable()->after('legal_representative_name');
            $table->string('subscriber_name')->nullable()->after('legal_representative_quality');
            $table->string('subscriber_function')->nullable()->after('subscriber_name');
            $table->string('subscriber_contact')->nullable()->after('subscriber_function');
            $table->decimal('commission_rate', 5, 2)->default(5.00)->after('subscriber_contact');
            $table->string('offer_package')->nullable()->after('commission_rate');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscription_forms', function (Blueprint $table) {
            $table->dropColumn([
                'parent_name',
                'professional_objectives',
                'managerial_experience',
                'region',
                'department',
                'commune',
                'sub_prefecture',
                'remuneration_level',
                'rccm_number',
                'dfe_number',
                'legal_form',
                'capital',
                'legal_representative_name',
                'legal_representative_quality',
                'subscriber_name',
                'subscriber_function',
                'subscriber_contact',
                'commission_rate',
                'offer_package'
            ]);
        });
    }
};
