<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cuando un cliente "borra" su cotización no se elimina: se marca con la fecha y queda cancelada,
        // para que el taller conserve el registro de lo que se pidió.
        Schema::table('quotes', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
