<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $parentId = DB::table('menus')->where('language', 'cashbacks')->value('parent');
        if (!$parentId) {
            $parentId = DB::table('menus')->where('language', 'campaigns')->value('parent');
        }
        if (!$parentId) {
            $parentId = DB::table('menus')->where('language', 'promo')->value('id');
        }
        if (!$parentId) {
            $parentId = DB::table('menus')->where('url', '#')->where('name', 'like', '%Promo%')->value('id');
        }

        $cashbackPriority = (int) (DB::table('menus')->where('language', 'cashbacks')->value('priority') ?: 101);

        if ($parentId && !DB::table('menus')->where('language', 'push_notifications')->exists()) {
            DB::table('menus')->insert([
                'name'       => 'Push Notifications',
                'language'   => 'push_notifications',
                'url'        => 'push-notifications',
                'icon'       => 'lab lab-notification',
                'priority'   => $cashbackPriority + 1,
                'status'     => 1,
                'parent'     => $parentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif ($parentId) {
            DB::table('menus')
                ->where('language', 'push_notifications')
                ->update([
                    'parent'     => $parentId,
                    'url'        => 'push-notifications',
                    'status'     => 1,
                    'priority'   => $cashbackPriority + 1,
                    'icon'       => 'lab lab-notification',
                    'name'       => 'Push Notifications',
                    'updated_at' => now(),
                ]);
        }

        $permission = Permission::firstOrCreate(
            ['name' => 'push_notifications', 'guard_name' => 'sanctum'],
            [
                'title' => 'Push Notifications',
                'url'   => 'push-notifications',
            ]
        );

        $roles = Role::query()
            ->where(function ($q) {
                $q->where('name', 'Admin')
                    ->orWhereHas('permissions', function ($p) {
                        $p->whereIn('name', ['campaigns', 'cashbacks', 'dashboard']);
                    });
            })
            ->get();

        foreach ($roles as $role) {
            $role->givePermissionTo($permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('menus')->where('language', 'push_notifications')->delete();

        $permission = Permission::where('name', 'push_notifications')->where('guard_name', 'sanctum')->first();
        if ($permission) {
            $permission->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
