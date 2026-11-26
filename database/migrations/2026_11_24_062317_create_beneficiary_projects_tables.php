<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Internal projects and their family assignments. No foreign keys, so applying
     * this migration cannot alter the existing orphan, sponsor, or donation tables.
     */
    public function up(): void
    {
        Schema::create('beneficiary_projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('drive_url', 500);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('beneficiary_project_families', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('beneficiary_project_id');
            $table->unsignedBigInteger('beneficiary_family_id');
            $table->timestamps();

            $table->unique(['beneficiary_project_id', 'beneficiary_family_id'], 'beneficiary_project_family_unique');
            $table->index('beneficiary_family_id', 'beneficiary_project_family_family_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiary_project_families');
        Schema::dropIfExists('beneficiary_projects');
    }
};
