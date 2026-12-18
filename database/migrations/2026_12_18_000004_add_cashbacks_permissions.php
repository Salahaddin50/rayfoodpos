<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            [
                'title'      => 'Cashbacks',
                'name'       => 'cashbacks',
                'guard_name' => 'sanctum',
                'url'        => 'cashbacks',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title'      => 'Cashbacks Create',
                'name'       => 'cashbacks_create',
                'guard_name' => 'sanctum',
                'url'        => 'cashbacks/create',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title'      => 'Cashbacks Edit',
                'name'       => 'cashbacks_edit',
                'guard_name' => 'sanctum',
                'url'        => 'cashbacks/edit',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title'      => 'Cashbacks Delete',
                'name'       => 'cashbacks_delete',
                'guard_name' => 'sanctum',
                'url'        => 'cashbacks/delete',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title'      => 'Cashbacks Show',
                'name'       => 'cashbacks_show',
                'guard_name' => 'sanctum',
                'url'        => 'cashbacks/show',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        $mainPermission = Permission::where('name', 'cashbacks')->first();
        if (!$mainPermission) {
            $mainPermission = Permission::create($permissions[0]);
        }

        for ($i = 1; $i < count($permissions); $i++) {
            $existingPermission = Permission::where('name', $permissions[$i]['name'])->first();
            if (!$existingPermission) {
                $permissions[$i]['parent_id'] = $mainPermission->id;
                Permission::create($permissions[$i]);
            }
        }

        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo(array_column($permissions, 'name'));
        }
    }

    public function down(): void
    {
        foreach (['cashbacks', 'cashbacks_create', 'cashbacks_edit', 'cashbacks_delete', 'cashbacks_show'] as $name) {
            Permission::where('name', $name)->delete();
        }
    }
};
