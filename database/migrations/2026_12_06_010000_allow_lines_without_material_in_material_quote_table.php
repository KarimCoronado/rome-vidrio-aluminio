<?php

use App\Models\QuoteLine;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Los productos sin precio automático (mosquiteros, canceles, ventanas...) se piden sin un material
 * del catálogo y con medidas aproximadas opcionales, así que material_id, width_cm y height_cm
 * pasan a aceptar null. Cada cambio va en su propia llamada y la llave foránea se suelta y se vuelve
 * a poner: así la migración funciona igual en MySQL (desarrollo) y en SQLite (pruebas).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_quote', function (Blueprint $table) {
            // Línea de marco elegida: clave de config/precios.php (economico o semi_lujo).
            $table->string('frame_line', 20)->nullable()->after('shape');
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->dropForeign(['material_id']);
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->unsignedBigInteger('material_id')->nullable()->change();
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->unsignedInteger('width_cm')->nullable()->change();
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->unsignedInteger('height_cm')->nullable()->change();
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->foreign('material_id')->references('id')->on('materials')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Antes de volver a exigir material y medidas hay que quitar las líneas que no los tienen.
        QuoteLine::whereNull('material_id')->orWhereNull('width_cm')->orWhereNull('height_cm')->delete();

        Schema::table('material_quote', function (Blueprint $table) {
            $table->dropForeign(['material_id']);
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->unsignedBigInteger('material_id')->nullable(false)->change();
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->unsignedInteger('width_cm')->nullable(false)->change();
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->unsignedInteger('height_cm')->nullable(false)->change();
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->foreign('material_id')->references('id')->on('materials')->restrictOnDelete();
        });

        Schema::table('material_quote', function (Blueprint $table) {
            $table->dropColumn('frame_line');
        });
    }
};
