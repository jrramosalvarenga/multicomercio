<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = $this->createPermissions();
        $company = $this->createDefaultCompany();
        $this->createSuperAdmin($company, $permissions);
    }

    private function createPermissions(): array
    {
        $modules = [
            'dashboard' => ['view'],
            'products' => ['view', 'create', 'edit', 'delete'],
            'categories' => ['view', 'create', 'edit', 'delete'],
            'inventory' => ['view', 'create', 'edit'],
            'customers' => ['view', 'create', 'edit', 'delete'],
            'suppliers' => ['view', 'create', 'edit', 'delete'],
            'invoices' => ['view', 'create', 'edit', 'delete', 'cancel'],
            'payments' => ['view', 'create'],
            'returns' => ['view', 'create', 'approve'],
            'pos' => ['view', 'operate'],
            'accounts_receivable' => ['view', 'create', 'edit'],
            'expenses' => ['view', 'create', 'edit', 'delete'],
            'accounting' => ['view', 'create', 'edit'],
            'reports' => ['view'],
            'users' => ['view', 'create', 'edit', 'delete'],
            'roles' => ['view', 'create', 'edit', 'delete'],
            'company' => ['view', 'edit'],
            'offers' => ['view', 'create', 'edit', 'delete'],
        ];

        $created = [];
        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                $created[] = Permission::firstOrCreate(
                    ['module' => $module, 'action' => $action],
                    ['description' => ucfirst($action) . ' ' . $module]
                );
            }
        }
        return $created;
    }

    private function createDefaultCompany(): Company
    {
        return Company::firstOrCreate(
            ['ruc' => '0000000000001'],
            [
                'name' => 'MultiComercio Demo',
                'address' => 'Dirección Principal',
                'phone' => '0999999999',
                'email' => 'demo@multicomercio.com',
                'currency' => 'HNL',
                'currency_symbol' => 'L',
                'plan' => 'enterprise',
                'is_active' => true,
            ]
        );
    }

    private function createSuperAdmin(Company $company, array $permissions): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@multicomercio.com'],
            [
                'company_id' => $company->id,
                'name' => 'Super Administrador',
                'password' => Hash::make('password'),
                'is_super_admin' => true,
                'is_active' => true,
            ]
        );

        $adminRole = Role::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Administrador'],
            ['description' => 'Rol con acceso completo', 'is_admin' => true]
        );

        $adminRole->permissions()->sync(array_map(fn($p) => $p->id, $permissions));
        $superAdmin->roles()->syncWithoutDetaching([$adminRole->id]);

        $vendorRole = Role::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Vendedor'],
            ['description' => 'Acceso a ventas y POS', 'is_admin' => false]
        );

        $vendorPermissions = Permission::whereIn('module', ['dashboard', 'products', 'customers', 'invoices', 'pos', 'payments'])
            ->whereIn('action', ['view', 'create'])
            ->pluck('id');
        $vendorRole->permissions()->sync($vendorPermissions);

        $this->command->info('✓ Super Admin: admin@multicomercio.com / password');
        $this->command->info('✓ Empresa: ' . $company->name);
    }
}
