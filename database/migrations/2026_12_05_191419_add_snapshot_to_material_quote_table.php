<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_quote', function (Blueprint $table) {
            // Qué producto se cotizó y con qué opciones.
            $table->string('category', 40)->nullable()->after('material_id');
            $table->string('shape', 20)->default('rectangulo')->after('category');
            $table->string('frame_tone', 20)->nullable()->after('shape');
            $table->boolean('installed')->default(false)->after('frame_tone');

            // Copia de lo cotizado: no cambia aunque el catálogo cambie después.
            $table->string('material_name')->nullable()->after('installed');
            $table->decimal('unit_price', 10, 2)->nullable()->after('material_name');
            $table->string('price_unit', 20)->nullable()->after('unit_price');
            $table->string('calculation_method', 40)->default('manual')->after('price_unit');
            $table->decimal('auto_price', 10, 2)->nullable()->after('calculation_method');
            $table->decimal('confirmed_price', 10, 2)->nullable()->after('auto_price');
            $table->decimal('subtotal', 10, 2)->nullable()->after('confirmed_price');
        });
    }

    public function down(): void
    {
        Schema::table('material_quote', function (Blueprint $table) {
            $table->dropColumn([
                'category', 'shape', 'frame_tone', 'installed',
                'material_name', 'unit_price', 'price_unit', 'calculation_method',
                'auto_price', 'confirmed_price', 'subtotal',
            ]);
        });
    }
};
