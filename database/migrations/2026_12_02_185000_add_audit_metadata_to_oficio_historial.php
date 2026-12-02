<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oficio_historial', function (Blueprint $table) {
            $table->string('tipo_actor', 20)->nullable();
            $table->json('cambios')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('oficio_historial', function (Blueprint $table) {
            $table->dropColumn(['tipo_actor', 'cambios']);
        });
    }
};
