<?php

namespace App\Application\Fidelidade;

use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\FidelidadeRepository;
use App\Domain\Enums\PerfilUsuario;
use App\Domain\Exceptions\ClienteNaoEncontradoException;
use App\Domain\Exceptions\ConsentimentoAusenteException;
use App\Domain\Exceptions\RegraDeNegocioException;
use App\Domain\Models\ContaFidelidade;
use App\Domain\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Casos de uso de leitura do programa de fidelidade (saldo e histórico).
 * Cliente consulta a própria conta; Gerente consulta a de um cliente (e a consulta é auditada).
 * Sem consentimento, os dados de fidelidade não são acessíveis (RN07).
 */
class ConsultarFidelidade
{
    public function __construct(
        private readonly FidelidadeRepository $fidelidade,
        private readonly AuditoriaRegistrador $auditoria,
    ) {
    }

    /** @return array{clienteId: int, saldoPontos: int, consentimentoFidelidade: bool} */
    public function saldo(Usuario $solicitante, ?int $clienteId): array
    {
        [$titular, $conta] = $this->contaDoTitular($solicitante, $clienteId);

        return [
            'clienteId' => $titular->id,
            'saldoPontos' => $this->fidelidade->saldo($conta),
            'consentimentoFidelidade' => (bool) $titular->consentimento_fidelidade,
        ];
    }

    public function historico(Usuario $solicitante, ?int $clienteId, int $pagina, int $limite): LengthAwarePaginator
    {
        [, $conta] = $this->contaDoTitular($solicitante, $clienteId);

        return $this->fidelidade->historico($conta, $pagina, $limite);
    }

    /** @return array{0: Usuario, 1: ContaFidelidade} */
    private function contaDoTitular(Usuario $solicitante, ?int $clienteId): array
    {
        if ($solicitante->perfil === PerfilUsuario::GERENTE) {
            if ($clienteId === null) {
                throw new RegraDeNegocioException(
                    'VALIDACAO_FALHOU',
                    'Os dados enviados são inválidos.',
                    422,
                    [['campo' => 'clienteId', 'mensagem' => 'O Gerente deve informar o clienteId.']],
                );
            }

            $titular = Usuario::where('id', $clienteId)->where('perfil', PerfilUsuario::CLIENTE->value)->first();
            if ($titular === null || $titular->estaAnonimizado()) {
                throw new ClienteNaoEncontradoException();
            }
        } else {
            // Cliente: o titular é sempre quem está logado, mesmo que envie outro clienteId.
            $titular = $solicitante;
        }

        if (! $titular->consentimento_fidelidade) {
            throw new ConsentimentoAusenteException();
        }

        $conta = $this->fidelidade->garantirConta($titular->id);

        if ($solicitante->perfil === PerfilUsuario::GERENTE) {
            $this->auditoria->registrar(
                'fidelidade.consultada',
                'contas_fidelidade',
                $conta->id,
                null,
                ['clienteId' => $titular->id],
                $solicitante->id,
            );
        }

        return [$titular, $conta];
    }
}
