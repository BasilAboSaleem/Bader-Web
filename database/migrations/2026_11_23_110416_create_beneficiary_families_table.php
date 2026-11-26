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
        Schema::create('beneficiary_families', function (Blueprint $table) {
            $table->id();
            $table->string('head_name');
            $table->string('national_id', 20)->unique();
            $table->string('wife_name')->nullable();
            $table->string('wife_national_id', 20)->nullable()->unique();
            $table->string('family_type', 40)->nullable();
            $table->unsignedSmallInteger('family_size')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('residence_status', 40)->nullable();
            $table->string('area', 40)->nullable();
            $table->string('shelter')->nullable();
            $table->string('displacement_type', 40)->nullable();
            $table->string('original_residence')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beneficiary_families');
    }
};
