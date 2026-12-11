<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimentos_pontos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conta_id')->constrained('contas_fidelidade')->restrictOnDelete();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->restrictOnDelete();
            $table->string('tipo', 10); // ACUMULO | RESGATE | ESTORNO
            $table->integer('pontos');
            $table->unsignedInteger('saldo_apos');
            $table->timestamp('criado_em')->useCurrent();

            $table->index('conta_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentos_pontos');
    }
};
