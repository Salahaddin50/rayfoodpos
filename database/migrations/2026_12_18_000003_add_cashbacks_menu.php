<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $promoMenu = DB::table('menus')->where('language', 'promo')->first();
        if (!$promoMenu) {
            return;
        }

        $existing = DB::table('menus')->where('language', 'cashbacks')->first();
        if ($existing) {
            return;
        }

        DB::table('menus')->insert([
            'name'       => 'Cashbacks',
            'language'   => 'cashbacks',
            'url'        => 'cashbacks',
            'icon'       => 'lab lab-wallet',
            'priority'   => 101,
            'status'     => 1,
            'parent'     => $promoMenu->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menus')->where('language', 'cashbacks')->delete();
    }
};
