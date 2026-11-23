<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sinonimias', function (Blueprint $table): void {
            $table->dropForeign(['producto_id']);
            $table->unsignedBigInteger('producto_id')->nullable()->change();
            $table->foreign('producto_id')
                ->references('id')
                ->on('productos')
                ->nullOnDelete();
        });

        Schema::table('productos', function (Blueprint $table): void {
            $table->string('nombre_comercial')->nullable()->after('nombre');
            $table->foreignId('sinonimia_id')
                ->nullable()
                ->after('nombre_comercial')
                ->constrained('sinonimias')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('sinonimias')->whereNull('producto_id')->exists()) {
            throw new RuntimeException('Cannot roll back while synonymias are not associated with a product.');
        }

        Schema::table('productos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('sinonimia_id');
            $table->dropColumn('nombre_comercial');
        });

        Schema::table('sinonimias', function (Blueprint $table): void {
            $table->dropForeign(['producto_id']);
            $table->unsignedBigInteger('producto_id')->nullable(false)->change();
            $table->foreign('producto_id')
                ->references('id')
                ->on('productos')
                ->cascadeOnDelete();
        });
    }
};
