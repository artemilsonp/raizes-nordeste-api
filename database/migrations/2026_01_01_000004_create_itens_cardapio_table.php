<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('itens_cardapio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->decimal('preco_unidade', 10, 2);
            $table->boolean('disponivel')->default(true);
            $table->date('vigente_de')->nullable();  // itens sazonais (ex.: período junino)
            $table->date('vigente_ate')->nullable();
            $table->timestamp('criado_em')->useCurrent();
            $table->timestamp('atualizado_em')->nullable();

            $table->unique(['unidade_id', 'produto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('itens_cardapio');
    }
};
