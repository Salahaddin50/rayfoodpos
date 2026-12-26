<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $promoMenu = DB::table('menus')->where('language', 'promo')->first();
        if ($promoMenu && !DB::table('menus')->where('language', 'banners')->exists()) {
            DB::table('menus')->insert([
                'name' => 'Banners',
                'language' => 'banners',
                'url' => 'banners',
                'icon' => 'lab lab-image',
                'priority' => 100,
                'status' => 1,
                'parent' => $promoMenu->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissions = [
            ['title' => 'Banners', 'name' => 'banners', 'url' => 'banners'],
            ['title' => 'Banners Create', 'name' => 'banners_create', 'url' => 'banners/create'],
            ['title' => 'Banners Edit', 'name' => 'banners_edit', 'url' => 'banners/edit'],
            ['title' => 'Banners Delete', 'name' => 'banners_delete', 'url' => 'banners/delete'],
        ];

        $main = Permission::where('name', 'banners')->where('guard_name', 'sanctum')->first();
        if (!$main) {
            $main = Permission::create([
                'title' => $permissions[0]['title'],
                'name' => $permissions[0]['name'],
                'guard_name' => 'sanctum',
                'url' => $permissions[0]['url'],
            ]);
        }

        foreach (array_slice($permissions, 1) as $permission) {
            if (!Permission::where('name', $permission['name'])->where('guard_name', 'sanctum')->exists()) {
                Permission::create([
                    'title' => $permission['title'],
                    'name' => $permission['name'],
                    'guard_name' => 'sanctum',
                    'url' => $permission['url'],
                    'parent_id' => $main->id,
                ]);
            }
        }

        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo(array_column($permissions, 'name'));
        }
    }

    public function down(): void
    {
        DB::table('menus')->where('language', 'banners')->delete();
        foreach (['banners', 'banners_create', 'banners_edit', 'banners_delete'] as $name) {
            Permission::where('name', $name)->delete();
        }
    }
};
