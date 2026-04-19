<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lichchieu') || Schema::hasColumn('lichchieu', 'id_rap')) {
            return;
        }

        Schema::table('lichchieu', function (Blueprint $table) {
            $table->unsignedBigInteger('id_rap')->nullable()->after('id_phim');
        });

        if (Schema::hasTable('khung_gio_chieu') && Schema::hasTable('phongchieu') && Schema::hasColumn('phongchieu', 'id_rap')) {
            $rows = DB::table('lichchieu')->select('id')->get();
            foreach ($rows as $l) {
                $slot = DB::table('khung_gio_chieu')->where('id_lich_chieu', $l->id)->orderBy('id')->first();
                if ($slot === null) {
                    continue;
                }
                $room = DB::table('phongchieu')->where('id', $slot->id_phong)->first();
                if ($room !== null && ! empty($room->id_rap)) {
                    DB::table('lichchieu')->where('id', $l->id)->update(['id_rap' => (int) $room->id_rap]);
                }
            }
        }

        $firstRap = Schema::hasTable('rapchieu')
            ? DB::table('rapchieu')->orderBy('id')->value('id')
            : null;
        if ($firstRap) {
            DB::table('lichchieu')->whereNull('id_rap')->update(['id_rap' => (int) $firstRap]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('lichchieu') && Schema::hasColumn('lichchieu', 'id_rap')) {
            Schema::table('lichchieu', function (Blueprint $table) {
                $table->dropColumn('id_rap');
            });
        }
    }
};
