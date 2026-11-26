<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Individual appeals for families already in the beneficiary registry.
     * No foreign keys, so this migration cannot alter orphan, sponsor, or donation tables.
     */
    public function up(): void
    {
        Schema::create('beneficiary_appeals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('beneficiary_family_id');
            $table->date('appealed_on');
            $table->string('need', 40);
            $table->string('status', 20)->default('waiting');
            $table->string('disbursement')->nullable();
            $table->date('disbursed_on')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['beneficiary_family_id', 'status'], 'beneficiary_appeals_family_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiary_appeals');
    }
};
