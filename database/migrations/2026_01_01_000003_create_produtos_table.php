<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('descricao', 255)->nullable();
            $table->string('categoria', 40);
            $table->decimal('preco_base', 10, 2);
            $table->boolean('sazonal')->default(false);
            $table->boolean('ativo')->default(true);
            $table->timestamp('criado_em')->useCurrent();
            $table->timestamp('atualizado_em')->nullable();

            $table->index('categoria');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
