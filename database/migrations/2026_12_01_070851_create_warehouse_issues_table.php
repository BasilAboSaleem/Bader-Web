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
        Schema::create('warehouse_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_item_id')->constrained('warehouse_items')->restrictOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->date('issued_on');
            $table->string('recipient');
            $table->string('manager_name');
            $table->string('manager_phone');
            $table->unsignedInteger('beneficiaries_count');
            $table->string('issue_number')->nullable();
            $table->string('roster_path')->nullable();
            $table->string('roster_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('warehouse_issues');
    }
};
