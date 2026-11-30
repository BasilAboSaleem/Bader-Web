<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_report_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('finance_report_group_families', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('finance_report_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('orphan_family_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['finance_report_group_id', 'orphan_family_id'], 'finance_group_family_unique');
        });

        $now = now();
        DB::table('finance_report_groups')->insert([
            ['name' => 'كفالة جهة رسمية', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'أحبكم في الله', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'تقارير فردية', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('finance_report_group_families');
        Schema::dropIfExists('finance_report_groups');
    }
};
