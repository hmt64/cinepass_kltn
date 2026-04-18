<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loai_ghe')) {
            Schema::create('loai_ghe', function (Blueprint $table) {
                $table->id();
                $table->string('ten', 100);
                $table->unsignedInteger('gia')->default(0);
                $table->unsignedSmallInteger('ma_tier')->unique();
            });

            DB::table('loai_ghe')->insert([
                ['ten' => 'Thường', 'gia' => 75000, 'ma_tier' => 10],
                ['ten' => 'VIP', 'gia' => 95000, 'ma_tier' => 20],
                ['ten' => 'Sweetbox', 'gia' => 150000, 'ma_tier' => 30],
            ]);
        }

        if (! Schema::hasTable('combo')) {
            Schema::create('combo', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 80)->unique();
                $table->string('ten', 190);
                $table->string('mo_ta', 500)->nullable();
                $table->unsignedInteger('gia')->default(0);
                $table->unsignedInteger('thu_tu')->default(0);
                $table->timestamps();
            });

            $now = now();
            $seed = [
                ['slug' => 'combo_doi', 'ten' => 'Combo Đôi', 'mo_ta' => '1 bắp lớn + 2 Coca lớn', 'gia' => 129000, 'thu_tu' => 1],
                ['slug' => 'combo_solo', 'ten' => 'Combo Solo', 'mo_ta' => '1 bắp vừa + 1 Coca vừa', 'gia' => 89000, 'thu_tu' => 2],
                ['slug' => 'bap_lon', 'ten' => 'Bắp rang bơ — lớn', 'mo_ta' => 'Bắp cỡ lớn', 'gia' => 65000, 'thu_tu' => 3],
                ['slug' => 'bap_vua', 'ten' => 'Bắp rang bơ — vừa', 'mo_ta' => 'Bắp cỡ vừa', 'gia' => 50000, 'thu_tu' => 4],
                ['slug' => 'coca_lon', 'ten' => 'Coca-Cola — lớn', 'mo_ta' => 'Ly 32oz', 'gia' => 39000, 'thu_tu' => 5],
                ['slug' => 'coca_vua', 'ten' => 'Coca-Cola — vừa', 'mo_ta' => 'Ly 22oz', 'gia' => 29000, 'thu_tu' => 6],
                ['slug' => 'nuoc_suoi', 'ten' => 'Nước suối', 'mo_ta' => 'Chai 500ml', 'gia' => 15000, 'thu_tu' => 7],
            ];
            foreach ($seed as &$row) {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
            }
            DB::table('combo')->insert($seed);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('combo');
        Schema::dropIfExists('loai_ghe');
    }
};
