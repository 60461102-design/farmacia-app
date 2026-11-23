<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            if (! Schema::hasColumn('productos', 'nombre')) {
                $table->string('nombre');
            }

            if (! Schema::hasColumn('productos', 'precio')) {
                $table->decimal('precio', 10, 2)->default(0);
            }

            if (! Schema::hasColumn('productos', 'stock')) {
                $table->integer('stock')->default(0);
            }

            if (! Schema::hasColumn('productos', 'codigo_producto')) {
                $table->string('codigo_producto', 50)->nullable();
            }

            if (! Schema::hasColumn('productos', 'codigo_barra')) {
                $table->string('codigo_barra', 50)->nullable();
            }

            if (! Schema::hasColumn('productos', 'presentacion')) {
                $table->string('presentacion', 100)->nullable();
            }

            if (! Schema::hasColumn('productos', 'concentacion')) {
                $table->string('concentacion', 100)->nullable();
            }

            if (! Schema::hasColumn('productos', 'accion_terapeutica')) {
                $table->string('accion_terapeutica')->nullable();
            }

            if (! Schema::hasColumn('productos', 'unidad_medida')) {
                $table->string('unidad_medida', 50)->nullable();
            }

            if (! Schema::hasColumn('productos', 'usa_receta')) {
                $table->boolean('usa_receta')->default(false);
            }

            if (! Schema::hasColumn('productos', 'imagen')) {
                $table->string('imagen')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->dropColumn([
                'nombre',
                'precio',
                'stock',
                'codigo_producto',
                'codigo_barra',
                'presentacion',
                'concentacion',
                'accion_terapeutica',
                'unidad_medida',
                'usa_receta',
                'imagen',
            ]);
        });
    }
};
