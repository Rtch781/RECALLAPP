<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Batch;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar tablas primero
        DB::table('batches')->delete();
        DB::table('products')->delete();
        
        // Crear productos DIRECTAMENTE (sin Factory)
        $products = [
            [
                'code' => 'CARNE-001',
                'name' => 'Carne de Res Premium',
                'description' => 'Cortes selectos de res',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'code' => 'POLLO-001',
                'name' => 'Pollo Entero Fresco',
                'description' => 'Pollo fresco entero',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'code' => 'CERDO-001',
                'name' => 'Cerdo Molido',
                'description' => 'Carne de cerdo molida',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'code' => 'EMB-001',
                'name' => 'Embutidos Mixtos',
                'description' => 'Variedad de embutidos',
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];
        
        foreach ($products as $productData) {
            $product = Product::create($productData);
            
            // Crear 2 lotes para cada producto
            Batch::create([
                'product_id' => $product->id,
                'lot_code' => 'LOTE-' . $product->code . '-001',
                'manufacture_date' => '2024-01-15',
                'expiry_date' => '2024-12-15',
                'quantity' => 1500,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            Batch::create([
                'product_id' => $product->id,
                'lot_code' => 'LOTE-' . $product->code . '-002',
                'manufacture_date' => '2024-03-20',
                'expiry_date' => '2025-03-20',
                'quantity' => 2000,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
        
        $this->command->info('✅ 4 productos y 8 lotes creados exitosamente!');
    }
}