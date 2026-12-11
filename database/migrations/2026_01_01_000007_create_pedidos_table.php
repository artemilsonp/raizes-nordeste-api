<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->nullable()->constrained('usuarios')->restrictOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->string('canal_pedido', 10); // APP | TOTEM | BALCAO | PICKUP | WEB
            $table->string('status', 30);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('desconto', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('forma_pagamento', 20);
            $table->string('chave_idempotencia', 100)->unique();
            $table->foreignId('campanha_id')->nullable()->constrained('campanhas')->restrictOnDelete();
            $table->timestamp('criado_em')->useCurrent();
            $table->timestamp('atualizado_em')->nullable();

            $table->index('canal_pedido');
            $table->index('status');
            $table->index(['unidade_id', 'criado_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
