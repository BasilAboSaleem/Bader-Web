<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One appeal may list several needs. The original need column stays
     * as the first need so existing rows remain readable.
     */
    public function up(): void
    {
        Schema::table('beneficiary_appeals', function (Blueprint $table) {
            $table->json('needs')->nullable()->after('need');
        });

        foreach (DB::table('beneficiary_appeals')->select('id', 'need')->get() as $row) {
            DB::table('beneficiary_appeals')->where('id', $row->id)->update([
                'needs' => json_encode([$row->need]),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('beneficiary_appeals', function (Blueprint $table) {
            $table->dropColumn('needs');
        });
    }
};
