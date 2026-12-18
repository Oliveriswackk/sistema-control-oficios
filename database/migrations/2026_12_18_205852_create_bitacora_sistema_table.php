
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacora_sistema', function (Blueprint $table) {
            $table->id();

            // Usuario que ejecutó la operación.
            $table->foreignId('usuario_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Área funcional donde ocurrió la operación.
            $table->string('modulo', 80);

            // Identificador de la operación.
            $table->string('accion', 100);

            // Entidad afectada. No requiere FK porque
            // el registro original puede eliminarse.
            $table->string('entidad', 100)->nullable();
            $table->unsignedBigInteger('entidad_id')->nullable();

            $table->text('descripcion')->nullable();

            // Datos relevantes antes y después de la operación.
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos')->nullable();

            $table->timestamps();

            $table->index('usuario_id');
            $table->index('modulo');
            $table->index('accion');
            $table->index('created_at');
            $table->index(['entidad', 'entidad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora_sistema');
    }
};
