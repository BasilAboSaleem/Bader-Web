<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Receipt confirmation lives on the project link. No foreign keys.
     */
    public function up(): void
    {
        Schema::table('beneficiary_project_families', function (Blueprint $table) {
            $table->string('receipt_status', 20)->default('waiting');
            $table->date('receipt_date')->nullable();
            $table->text('receipt_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('beneficiary_project_families', function (Blueprint $table) {
            $table->dropColumn(['receipt_status', 'receipt_date', 'receipt_note']);
        });
    }
};
