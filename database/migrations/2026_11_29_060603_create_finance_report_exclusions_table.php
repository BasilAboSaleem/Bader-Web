<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_report_exclusions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('orphan_family_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['orphan_family_id', 'period_year', 'period_month'], 'finance_exclusions_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_report_exclusions');
    }
};
