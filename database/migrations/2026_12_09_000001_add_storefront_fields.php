<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('costumes', function (Blueprint $table) {
            $table->string('film_name')->nullable()->after('category_id');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->text('description')->nullable()->after('address');
            $table->string('email')->nullable()->after('phone');
            $table->string('whatsapp')->nullable()->after('email');
            $table->string('instagram')->nullable()->after('whatsapp');
            $table->string('operating_hours')->nullable()->after('instagram');
            $table->string('bank_account')->nullable()->after('operating_hours');
            $table->date('joined_at')->nullable()->after('bank_account');
        });

        DB::table('settings')->where('key', 'late_fee_per_day')->update(['value' => '20000']);
        DB::table('settings')->where('key', 'max_late_fee')->update(['value' => '0']);
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'description', 'email', 'whatsapp', 'instagram',
                'operating_hours', 'bank_account', 'joined_at',
            ]);
        });

        Schema::table('costumes', function (Blueprint $table) {
            $table->dropColumn('film_name');
        });
    }
};
