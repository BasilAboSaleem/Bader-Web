<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The start date is entered when a project is created.
     * The end date is entered when the project is closed.
     */
    public function up(): void
    {
        Schema::table('beneficiary_projects', function (Blueprint $table) {
            $table->date('started_on')->nullable()->after('note');
            $table->date('ended_on')->nullable()->after('started_on');
        });
    }

    public function down(): void
    {
        Schema::table('beneficiary_projects', function (Blueprint $table) {
            $table->dropColumn(['started_on', 'ended_on']);
        });
    }
};
