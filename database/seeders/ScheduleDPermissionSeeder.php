<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ScheduleDPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['schedule-d.view', 'schedule-d.manage', 'schedule-d.import'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $viewer = Role::findOrCreate('schedule-d-viewer', 'web');
        $viewer->givePermissionTo('schedule-d.view');
        $manager = Role::findOrCreate('schedule-d-manager', 'web');
        $manager->givePermissionTo(['schedule-d.view', 'schedule-d.manage', 'schedule-d.import']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
