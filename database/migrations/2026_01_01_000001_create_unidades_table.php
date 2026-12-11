<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 120);
            $table->string('cidade', 80);
            $table->string('uf', 2);
            $table->string('regiao', 30);
            $table->string('formato', 20)->default('COMPLETA'); // COMPLETA | REDUZIDA
            $table->boolean('ativa')->default(true);
            $table->timestamp('criado_em')->useCurrent();
            $table->timestamp('atualizado_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidades');
    }
};
