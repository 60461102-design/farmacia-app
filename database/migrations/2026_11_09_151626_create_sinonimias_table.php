<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sinonimias')) {
            Schema::create('sinonimias', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 255);
                $table->text('descripcion')->nullable();
                $table->unsignedBigInteger('producto_id');
                $table->timestamps();

                // Relación directa y segura
                $table->foreign('producto_id')->references('id')->on('productos')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sinonimias');
    }
};
