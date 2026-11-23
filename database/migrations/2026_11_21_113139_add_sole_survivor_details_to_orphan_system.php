<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orphan_families', function (Blueprint $table) {
            $table->date('mother_death_date')->nullable()->after('mother_birth_date');
            $table->string('mother_death_cause')->nullable()->after('mother_death_date');

            $table->string('guardian_full_name')->nullable()->after('contact_phone');
            $table->string('guardian_national_id', 20)->nullable()->after('guardian_full_name');
            $table->date('guardian_birth_date')->nullable()->after('guardian_national_id');
            $table->string('guardian_passport_number', 30)->nullable()->after('guardian_birth_date');
            $table->string('guardian_relation', 100)->nullable()->after('guardian_passport_number');
            $table->string('guardian_residence_area', 50)->nullable()->after('guardian_relation');
            $table->string('guardian_neighborhood')->nullable()->after('guardian_residence_area');
            $table->string('guardian_nearest_landmark')->nullable()->after('guardian_neighborhood');
            $table->string('guardian_birth_country', 100)->nullable()->after('guardian_nearest_landmark');
            $table->string('guardian_birth_place')->nullable()->after('guardian_birth_country');
            $table->string('guardian_nationality', 100)->nullable()->after('guardian_birth_place');
            $table->string('guardian_phone', 30)->nullable()->after('guardian_nationality');
        });

        Schema::table('orphans', function (Blueprint $table) {
            $table->string('birth_place')->nullable()->after('birth_date');
            $table->string('residence_area', 50)->nullable()->after('national_id');
        });
    }

    public function down(): void
    {
        Schema::table('orphans', function (Blueprint $table) {
            $table->dropColumn(['birth_place', 'residence_area']);
        });

        Schema::table('orphan_families', function (Blueprint $table) {
            $table->dropColumn([
                'mother_death_date',
                'mother_death_cause',
                'guardian_full_name',
                'guardian_national_id',
                'guardian_birth_date',
                'guardian_passport_number',
                'guardian_relation',
                'guardian_residence_area',
                'guardian_neighborhood',
                'guardian_nearest_landmark',
                'guardian_birth_country',
                'guardian_birth_place',
                'guardian_nationality',
                'guardian_phone',
            ]);
        });
    }
};
