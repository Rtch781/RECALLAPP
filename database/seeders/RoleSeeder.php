<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $roles = [
            ['id' => 1, 'name' => 'admin', 'description' => 'Administrador del sistema'],
            ['id' => 2, 'name' => 'produccion', 'description' => 'Personal de producción'],
            ['id' => 3, 'name' => 'qa', 'description' => 'Aseguramiento de calidad'],
            ['id' => 4, 'name' => 'coordinador', 'description' => 'Coordinador de recall'],
            ['id' => 5, 'name' => 'comite', 'description' => 'Miembro del comité'],
            ['id' => 6, 'name' => 'logistica', 'description' => 'Personal de logística'],
            ['id' => 7, 'name' => 'auditor', 'description' => 'Auditor interno'],
        ];
        
        DB::table('roles')->insert($roles);
        
        $this->command->info('✅ Roles creados exitosamente!');
    }
}