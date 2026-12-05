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
        Schema::create('warehouse_reversals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_item_id')->constrained('warehouse_items')->restrictOnDelete();
            $table->foreignId('warehouse_receipt_id')->nullable()->unique()->constrained('warehouse_receipts')->restrictOnDelete();
            $table->foreignId('warehouse_issue_id')->nullable()->unique()->constrained('warehouse_issues')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->date('reversed_on');
            $table->string('reason', 2000);
            $table->string('reversed_by');
            $table->string('reversal_number')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_reversals');
    }
};
