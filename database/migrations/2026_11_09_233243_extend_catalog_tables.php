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
        if (! Schema::hasColumn('laboratorios', 'persona_contacto')) {
            Schema::table('laboratorios', function (Blueprint $table): void {
                $table->string('persona_contacto')->nullable()->after('nombre');
            });
        }

        if (! Schema::hasColumn('formas_farmaceuticas', 'codigo')) {
            Schema::table('formas_farmaceuticas', function (Blueprint $table): void {
                $table->string('codigo', 30)->nullable()->after('id');
            });
        }

        if (! Schema::hasColumn('denominaciones_comunes_internacionales', 'descripcion')) {
            Schema::table('denominaciones_comunes_internacionales', function (Blueprint $table): void {
                $table->text('descripcion')->nullable()->after('nombre');
            });
        }

        if (! Schema::hasColumn('denominaciones_comunes_internacionales', 'estado')) {
            Schema::table('denominaciones_comunes_internacionales', function (Blueprint $table): void {
                $table->string('estado', 20)->default('activo')->after('descripcion');
            });
        }

        if (! Schema::hasColumn('sinonimias', 'denominacion_id')) {
            Schema::table('sinonimias', function (Blueprint $table): void {
                $table->foreignId('denominacion_id')
                    ->nullable()
                    ->constrained('denominaciones_comunes_internacionales')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('presentaciones')) {
            Schema::create('presentaciones', function (Blueprint $table): void {
                $table->id();
                $table->string('nombre', 100)->unique();
                $table->text('descripcion')->nullable();
                $table->string('estado', 20)->default('activo');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('presentaciones');

        if (Schema::hasColumn('sinonimias', 'denominacion_id')) {
            Schema::table('sinonimias', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('denominacion_id');
            });
        }

        foreach ([
            'denominaciones_comunes_internacionales' => ['estado', 'descripcion'],
            'formas_farmaceuticas' => ['codigo'],
            'laboratorios' => ['persona_contacto'],
        ] as $tableName => $columns) {
            $existingColumns = array_filter($columns, fn (string $column): bool => Schema::hasColumn($tableName, $column));

            if ($existingColumns !== []) {
                Schema::table($tableName, function (Blueprint $table) use ($existingColumns): void {
                    $table->dropColumn($existingColumns);
                });
            }
        }
    }
};
