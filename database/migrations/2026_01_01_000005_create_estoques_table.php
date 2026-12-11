<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Estoque próprio de cada unidade. A baixa é feita por UPDATE condicional
        // (quantidade >= solicitado), o que impede saldo negativo mesmo sem CHECK.
        Schema::create('estoques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->unsignedInteger('quantidade')->default(0);
            $table->unsignedInteger('estoque_minimo')->default(0);
            $table->timestamp('criado_em')->useCurrent();
            $table->timestamp('atualizado_em')->nullable();

            $table->unique(['unidade_id', 'produto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estoques');
    }
};
