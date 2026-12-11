<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimentos_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estoque_id')->constrained('estoques')->restrictOnDelete();
            $table->string('tipo', 10); // ENTRADA | SAIDA | AJUSTE | ESTORNO
            $table->unsignedInteger('quantidade');
            $table->string('motivo', 200)->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->restrictOnDelete();
            $table->timestamp('criado_em')->useCurrent();

            $table->index('estoque_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentos_estoque');
    }
};
