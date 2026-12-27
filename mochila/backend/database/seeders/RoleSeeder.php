<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Resetear cache de roles y permisos
        app()['cache']->forget('spatie.permission.cache');

        // Crear Roles (nombres en español: son los que valida CheckRole y
        // UserController::updateRole en toda la app)
        $admin = Role::updateOrCreate(['name' => 'administrador', 'guard_name' => 'api']);
        $moderator = Role::updateOrCreate(['name' => 'moderador', 'guard_name' => 'api']);
        $client = Role::updateOrCreate(['name' => 'cliente', 'guard_name' => 'api']);

        // Crear Permisos (nombres usados por $this->authorize(...) en UserController)
        $permissions = [
            'ver_usuarios',
            'editar_perfil',
            'eliminar_cuenta',
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission, 'guard_name' => 'api']
            );
        }

        // Solo Admin gestiona usuarios (ver_usuarios); los tres roles pueden
        // editar su propio perfil y eliminar su propia cuenta.
        $admin->syncPermissions(Permission::all());
        $moderator->syncPermissions(['editar_perfil', 'eliminar_cuenta']);
        $client->syncPermissions(['editar_perfil', 'eliminar_cuenta']);
    }
}
