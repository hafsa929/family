<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الصرف من رصيد عضو:
 * member_id            = العضو الذي صُرف المبلغ من رصيده (فارغ = من رصيد الصندوق العام)
 * beneficiary_user_id  = العضو المستفيد إن كان المستفيد من الأعضاء (فارغ = شخص من خارج الأعضاء)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'member_id')) {
                $table->unsignedBigInteger('member_id')->nullable()->after('amount')->index();
            }
            if (! Schema::hasColumn('expenses', 'beneficiary_user_id')) {
                $table->unsignedBigInteger('beneficiary_user_id')->nullable()->after('beneficiary')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (Schema::hasColumn('expenses', 'member_id')) {
                $table->dropIndex(['member_id']);
                $table->dropColumn('member_id');
            }
            if (Schema::hasColumn('expenses', 'beneficiary_user_id')) {
                $table->dropIndex(['beneficiary_user_id']);
                $table->dropColumn('beneficiary_user_id');
            }
        });
    }
};
