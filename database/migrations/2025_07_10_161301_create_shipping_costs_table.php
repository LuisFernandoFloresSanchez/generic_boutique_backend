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
        Schema::create('shipping_costs', function (Blueprint $table) {
            $table->id();
            $table->string('state', 100)->comment('Nombre del estado de la república');
            $table->decimal('cost', 8, 2)->comment('Costo de envío para este estado');
            $table->boolean('status')->default(1)->comment('Estado activo/inactivo del costo de envío');
            $table->integer('estimated_days')->nullable()->comment('Días estimados de entrega');
            $table->timestamps();
            
            // Índices
            $table->index('state');
            $table->index('status');
            $table->unique('state'); // Para evitar estados duplicados
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_costs');
    }
};
