<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // لا نكسر التشغيل إذا كانت هناك اشتراكات مكررة قديمة — نسجل تحذيراً فقط
        $duplicates = DB::table('contributions')
            ->select('user_id', 'month')
            ->groupBy('user_id', 'month')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($duplicates > 0) {
            Log::warning("contributions: {$duplicates} تكرار (عضو/شهر) — لم يُضف القيد الفريد. نظّف التكرار ثم أعد تشغيل الترحيل.");

            return;
        }

        Schema::table('contributions', function (Blueprint $table) {
            $table->unique(['user_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'month']);
        });
    }
};
