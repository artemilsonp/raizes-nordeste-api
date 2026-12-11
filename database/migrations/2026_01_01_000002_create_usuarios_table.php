<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('email', 160)->unique();
            $table->string('senha_hash');
            $table->string('perfil', 20); // CLIENTE | ATENDENTE | COZINHA | GERENTE
            $table->foreignId('unidade_id')->nullable()->constrained('unidades')->restrictOnDelete();
            $table->date('data_nascimento')->nullable();
            $table->boolean('consentimento_fidelidade')->default(false);
            $table->timestamp('consentimento_em')->nullable();
            $table->string('versao_termo', 20)->nullable();
            $table->timestamp('anonimizado_em')->nullable();
            $table->timestamp('criado_em')->useCurrent();
            $table->timestamp('atualizado_em')->nullable();

            $table->index('perfil');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
