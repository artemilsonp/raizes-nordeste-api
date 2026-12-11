<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Uma linha por tentativa: o pagamento é desacoplado do pedido.
        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            $table->decimal('valor', 10, 2);
            $table->string('status', 10); // PENDENTE | APROVADO | RECUSADO | TIMEOUT
            $table->string('transacao_externa', 60)->nullable();
            $table->json('payload_resposta')->nullable();
            $table->string('chave_idempotencia', 120)->unique();
            $table->timestamp('criado_em')->useCurrent();

            $table->index('pedido_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
    }
};
