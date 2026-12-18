<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menus')
            ->where('language', 'cashbacks')
            ->update([
                'icon'       => 'lab lab-cash',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('menus')
            ->where('language', 'cashbacks')
            ->update([
                'icon'       => 'lab lab-wallet',
                'updated_at' => now(),
            ]);
    }
};
