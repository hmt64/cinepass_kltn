<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tin_tuc', function (Blueprint $table) {
            $table->string('img', 255)->nullable()->after('tieu_de');
        });
    }

    public function down(): void
    {
        Schema::table('tin_tuc', function (Blueprint $table) {
            $table->dropColumn('img');
        });
    }
};
