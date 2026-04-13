<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rapchieu')) {
            Schema::create('rapchieu', function (Blueprint $table) {
                $table->id();
                $table->string('name', 190);
                $table->string('dia_chi', 500)->nullable();
            });

            DB::table('rapchieu')->insert([
                'name' => 'CinePass Hà Đông',
                'dia_chi' => null,
            ]);
        }

        if (Schema::hasTable('phongchieu') && ! Schema::hasColumn('phongchieu', 'id_rap')) {
            Schema::table('phongchieu', function (Blueprint $table) {
                $table->unsignedBigInteger('id_rap')->nullable()->after('id');
            });

            $firstRapId = DB::table('rapchieu')->orderBy('id')->value('id');
            if ($firstRapId) {
                DB::table('phongchieu')->whereNull('id_rap')->update(['id_rap' => $firstRapId]);
            }
        }

        if (Schema::hasTable('ve') && ! Schema::hasColumn('ve', 'cho_thanh_toan_den')) {
            Schema::table('ve', function (Blueprint $table) {
                $table->dateTime('cho_thanh_toan_den')->nullable()->after('ngay_dat');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ve') && Schema::hasColumn('ve', 'cho_thanh_toan_den')) {
            Schema::table('ve', function (Blueprint $table) {
                $table->dropColumn('cho_thanh_toan_den');
            });
        }

        if (Schema::hasTable('phongchieu') && Schema::hasColumn('phongchieu', 'id_rap')) {
            Schema::table('phongchieu', function (Blueprint $table) {
                $table->dropColumn('id_rap');
            });
        }

        Schema::dropIfExists('rapchieu');
    }
};
