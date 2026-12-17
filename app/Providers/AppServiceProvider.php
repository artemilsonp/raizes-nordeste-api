<?php

namespace App\Providers;

use App\Domain\Contracts\AuditoriaConsulta;
use App\Domain\Contracts\AuditoriaRegistrador;
use App\Domain\Contracts\CatalogoRepository;
use App\Domain\Contracts\EstoqueRepository;
use App\Domain\Contracts\FidelidadeRepository;
use App\Domain\Contracts\GatewayPagamento;
use App\Domain\Contracts\PedidoRepository;
use App\Domain\Contracts\UsuarioRepository;
use App\Infrastructure\Auditoria\AuditoriaLogger;
use App\Infrastructure\Repositories\EloquentAuditoriaConsulta;
use App\Infrastructure\Repositories\EloquentCatalogoRepository;
use App\Infrastructure\Pagamento\GatewayPagamentoMock;
use App\Infrastructure\Repositories\EloquentEstoqueRepository;
use App\Infrastructure\Repositories\EloquentFidelidadeRepository;
use App\Infrastructure\Repositories\EloquentPedidoRepository;
use App\Infrastructure\Repositories\EloquentUsuarioRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Contratos do Domain -> implementações da Infrastructure.
        $this->app->bind(UsuarioRepository::class, EloquentUsuarioRepository::class);
        $this->app->bind(CatalogoRepository::class, EloquentCatalogoRepository::class);
        $this->app->bind(EstoqueRepository::class, EloquentEstoqueRepository::class);
        $this->app->bind(PedidoRepository::class, EloquentPedidoRepository::class);
        $this->app->bind(FidelidadeRepository::class, EloquentFidelidadeRepository::class);
        $this->app->bind(GatewayPagamento::class, GatewayPagamentoMock::class);
        $this->app->bind(AuditoriaRegistrador::class, AuditoriaLogger::class);
        $this->app->bind(AuditoriaConsulta::class, EloquentAuditoriaConsulta::class);
    }

    public function boot(): void
    {
        // Mensagens de validação em português (lang/pt_BR/validation.php).
        app()->setLocale('pt_BR');

        // Respostas de recurso único sem o envelope "data" (conforme contrato da API).
        JsonResource::withoutWrapping();

        // Limite de tentativas de login por e-mail + IP (resposta 429).
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')) . '|' . $request->ip());
        });
    }
}
