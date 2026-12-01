<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('productos', 'descripcion')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->text('descripcion')->nullable()->after('nombre_comercial');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('productos', 'descripcion')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->dropColumn('descripcion');
            });
        }
    }
};
