<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('ordenes_compra', function (Blueprint $table) {
            $table->id();
            $table->string('numero_orden')->unique();
            $table->string('proveedor');
            $table->string('email_proveedor')->nullable();
            $table->enum('estado', ['borrador', 'pendiente', 'enviada', 'recibida', 'cancelada'])->default('borrador');
            $table->date('fecha_orden');
            $table->date('fecha_esperada_entrega')->nullable();
            $table->date('fecha_recepcion')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->text('notas')->nullable();
            $table->text('notas_recepcion')->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Índices
            $table->index('numero_orden');
            $table->index('proveedor');
            $table->index('estado');
            $table->index('fecha_orden');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ordenes_compra');
    }
};
