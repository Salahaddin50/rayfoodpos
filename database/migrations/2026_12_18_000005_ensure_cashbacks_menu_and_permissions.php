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
        // Prefer the same parent as Campaigns so Cashbacks always sits beside it.
        $parentId = DB::table('menus')->where('language', 'campaigns')->value('parent');
        if (!$parentId) {
            $parentId = DB::table('menus')->where('language', 'promo')->value('id');
        }
        if (!$parentId) {
            $parentId = DB::table('menus')->where('url', '#')->where('name', 'like', '%Promo%')->value('id');
        }

        if ($parentId && !DB::table('menus')->where('language', 'cashbacks')->exists()) {
            DB::table('menus')->insert([
                'name'       => 'Cashbacks',
                'language'   => 'cashbacks',
                'url'        => 'cashbacks',
                'icon'       => 'lab lab-offers',
                'priority'   => 101,
                'status'     => 1,
                'parent'     => $parentId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif ($parentId) {
            DB::table('menus')
                ->where('language', 'cashbacks')
                ->update([
                    'parent'     => $parentId,
                    'url'        => 'cashbacks',
                    'status'     => 1,
                    'priority'   => 101,
                    'icon'       => 'lab lab-offers',
                    'updated_at' => now(),
                ]);
        }

        $permissionDefs = [
            'cashbacks'        => ['title' => 'Cashbacks', 'url' => 'cashbacks'],
            'cashbacks_create' => ['title' => 'Cashbacks Create', 'url' => 'cashbacks/create'],
            'cashbacks_edit'   => ['title' => 'Cashbacks Edit', 'url' => 'cashbacks/edit'],
            'cashbacks_delete' => ['title' => 'Cashbacks Delete', 'url' => 'cashbacks/delete'],
            'cashbacks_show'   => ['title' => 'Cashbacks Show', 'url' => 'cashbacks/show'],
        ];

        $main = Permission::firstOrCreate(
            ['name' => 'cashbacks', 'guard_name' => 'sanctum'],
            ['title' => $permissionDefs['cashbacks']['title'], 'url' => $permissionDefs['cashbacks']['url']]
        );

        foreach ($permissionDefs as $name => $meta) {
            if ($name === 'cashbacks') {
                continue;
            }
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'sanctum'],
                [
                    'title'     => $meta['title'],
                    'url'       => $meta['url'],
                    'parent_id' => $main->id,
                ]
            );
        }

        $permissionNames = array_keys($permissionDefs);

        // Grant to every role that already has campaigns (and Admin as fallback).
        $roles = Role::query()
            ->where(function ($q) {
                $q->where('name', 'Admin')
                    ->orWhereHas('permissions', function ($p) {
                        $p->where('name', 'campaigns');
                    });
            })
            ->get();

        foreach ($roles as $role) {
            $role->givePermissionTo($permissionNames);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep data; this migration is an ensure/fix.
    }
};
