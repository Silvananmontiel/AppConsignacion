<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Illuminate\Database\Eloquent\Casts\Attribute;



class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar caché de permisos para evitar problemas
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Crear roles
        $roleSistemas = Role::firstOrCreate(['name' => 'sistemas', 'guard_name' => 'web']);
        $roleAdmin = Role::firstOrCreate(['name' => 'administracion', 'guard_name' => 'web']);
        $roleCompras = Role::firstOrCreate(['name' => 'compras', 'guard_name' => 'web']);
        $roleProveedor = Role::firstOrCreate(['name' => 'proveedor', 'guard_name' => 'web']);
        $roleAuditoria = Role::firstOrCreate(['name' => 'auditoria', 'guard_name' => 'web']);

        // Crear permisos basados en los módulos de la aplicación
        // Permisos para facturas
        Permission::firstOrCreate(['name' => 'facturas.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'facturas.pay', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'facturas.return', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'facturas.download', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'facturas.upload', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'facturas.edit', 'guard_name' => 'web']);

        // Permisos para ventas
        Permission::firstOrCreate(['name' => 'ventas.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'ventas.edit', 'guard_name' => 'web']);

        // Permisos para reportes
        Permission::firstOrCreate(['name' => 'reportes.view', 'guard_name' => 'web']);

        // Asignar permisos a roles

        // El rol 'sistemas' tiene todos los permisos.
        $roleSistemas->givePermissionTo(Permission::all());

        // Rol 'administracion'
        $roleAdmin->syncPermissions([
            'facturas.view',
            'facturas.pay',
            'facturas.return',
            'facturas.download',
            'facturas.upload',
            'facturas.edit',
            'ventas.view',
            'ventas.edit',
            'reportes.view',
        ]);

        // Rol 'proveedor'
        $roleProveedor->syncPermissions(['reportes.view', 'facturas.upload']);
    }
}
