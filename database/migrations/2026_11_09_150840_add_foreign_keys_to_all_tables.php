<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->foreign('categoria_id')->references('id')->on('categorias')->onDelete('restrict');
            $table->foreign('forma_farmaceutica_id')->references('id')->on('formas_farmaceuticas')->onDelete('restrict');
            $table->foreign('laboratorio_id')->references('id')->on('laboratorios')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropForeign(['categoria_id']);
            $table->dropForeign(['forma_farmaceutica_id']);
            $table->dropForeign(['laboratorio_id']);
        });
    }
};
