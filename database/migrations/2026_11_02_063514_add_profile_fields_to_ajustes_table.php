<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('ajustes', function (Blueprint $table) {
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->string('direccion');
            $table->string('telefono');
            $table->string('email');
            $table->string('divisa');
            $table->string('logo')->nullable();
            $table->string('web')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ajustes', function (Blueprint $table) {
            $table->dropColumn([
                'nombre',
                'descripcion',
                'direccion',
                'telefono',
                'email',
                'divisa',
                'logo',
                'web',
            ]);
        });
    }
};
