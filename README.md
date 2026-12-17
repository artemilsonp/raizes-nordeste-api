# Raízes do Nordeste — API Back-end

API REST da rede de lanchonetes **Raízes do Nordeste**, desenvolvida para a **Eletiva IV: Projeto Multidisciplinar – Trilha Back-end** (UNINTER).
Implementa o **Fluxo A** do MVP: **pedido → pagamento (mock) → atualização de status**, com persistência em banco, autenticação por token e controle de acesso por perfil.

| Item | Onde está |
|---|---|
| Repositório | https://github.com/artemilsonp/raizes-nordeste-api |
| Swagger / OpenAPI (interface) | `http://127.0.0.1:8000/docs/index.html` (rota `/docs/index.html` da própria API) |
| Swagger / OpenAPI (arquivo) | [`public/docs/openapi.yaml`](public/docs/openapi.yaml) |
| Coleção Postman | [`docs/postman/raizes-nordeste.postman_collection.json`](docs/postman/raizes-nordeste.postman_collection.json) |
| Ambiente Postman | [`docs/postman/raizes-nordeste.postman_environment.json`](docs/postman/raizes-nordeste.postman_environment.json) |
| DER e demais diagramas | [`docs/diagramas/`](docs/diagramas/) (DER: `02-der.png`) |
| Relatório (PDF) | enviado à parte, conforme o roteiro |

**Autor:** Artemilson Portela Moraes — RU 3277068

---

## 1. Requisitos

- **PHP 8.2 ou superior**, com as extensões `pdo_sqlite`, `sqlite3`, `mbstring`, `xml`, `curl`, `fileinfo`, `openssl` (o Laravel 12 pede PHP ≥ 8.2; o projeto foi desenvolvido com PHP 8.5)
- **Composer 2**
- **Git**
- **Postman** (ou Insomnia) para a coleção de testes
- Não é necessário instalar MySQL: o banco é **SQLite** (um arquivo)

## 2. Configuração do ambiente (`.env`)

```bash
git clone https://github.com/artemilsonp/raizes-nordeste-api.git
cd raizes-nordeste-api
cp .env.example .env
```

O arquivo [`.env.example`](.env.example) já vem pronto para uso local (SQLite). As variáveis do projeto são:

| Variável | Padrão | Função |
|---|---|---|
| `RAIZES_TOKEN_MINUTOS` | `720` | Validade do token (12 horas) |
| `RAIZES_PONTOS_POR_REAL` | `1` | Pontos ganhos por real pago |
| `RAIZES_PONTOS_PARA_RESGATE` | `100` | Pontos necessários por resgate |
| `RAIZES_DESCONTO_POR_RESGATE` | `5.00` | Desconto (R$) por resgate |
| `RAIZES_MOCK_CABECALHO` | `true` | Permite simular o gateway com o cabeçalho `X-Mock-Pagamento` (usar `false` em produção) |

## 3. Instalação

```bash
composer install
php artisan key:generate
touch database/database.sqlite
```

## 4. Migrations e seed

```bash
php artisan migrate --seed
```

Cria as tabelas e carrega os dados de exemplo. Para **zerar o banco e recomeçar** (recomendado antes de rodar a coleção do Postman):

```bash
php artisan migrate:fresh --seed
```

**Dados criados pelo seed**

- 3 unidades: 1 Boa Viagem (Recife), 2 Pelourinho (Salvador), 3 Paulista (São Paulo, preços +10%)
- 8 produtos (o produto 1 é a *Tapioca de queijo coalho*, R$ 12,50; os produtos 7 e 8 são sazonais) e estoque de 100 unidades por item
- Contas de teste (senha de todas: `Senha@123`):

| E-mail | Perfil | Observação |
|---|---|---|
| `gerente@raizes.test` | GERENTE | acesso total |
| `atendente@raizes.test` | ATENDENTE | lotado na unidade 1 |
| `cozinha@raizes.test` | COZINHA | lotado na unidade 1 |
| `cliente@raizes.test` | CLIENTE | com consentimento de fidelidade |
| `cliente2@raizes.test` | CLIENTE | **sem** consentimento de fidelidade |

## 5. Subir a API

```bash
php artisan serve
```

A API fica em **`http://127.0.0.1:8000/api/v1`**. Teste: `GET http://127.0.0.1:8000/api/v1/health` deve responder `{"status":"ok", ...}`.

> Quem usa o Lerd (como o autor) acessa por `https://raizes-nordeste-api.test/api/v1`; nesse caso ajuste a variável `baseUrl` do Postman.

## 6. Documentação Swagger / OpenAPI

Com a API no ar, abra **`http://127.0.0.1:8000/docs/index.html`**.

1. Em **Autenticação → POST /auth/login**, clique em *Try it out* e *Execute* (o exemplo do gerente já vem preenchido).
2. Copie o valor de `accessToken` da resposta.
3. Clique em **Authorize**, cole o token e confirme.
4. Use *Try it out* em qualquer rota protegida.

A especificação cobre **todas as rotas reais** da API (28 operações), com exemplos de requisição/resposta e códigos de status. Um teste automatizado (`OpenApiTest`) compara o `openapi.yaml` com as rotas registradas e falha se divergirem. A página carrega o Swagger UI por CDN (é necessário acesso à internet para visualizá-la).

## 7. Testes automatizados

```bash
php artisan test
```

São **mais de 200 testes** (unitários e de integração/API) que cobrem autenticação, perfis, catálogo, estoque, pedidos, pagamento mock, cancelamento, fidelidade, auditoria, mensagens de erro e a conformidade do Swagger. Os testes usam um banco SQLite **em memória** e fazem o próprio seed: **não é preciso preparar nada nem rodar `migrate`** antes, e eles não alteram o banco de desenvolvimento.

## 8. Coleção Postman (testes de API)

1. No Postman: **Import** → selecione `docs/postman/raizes-nordeste.postman_collection.json` e `docs/postman/raizes-nordeste.postman_environment.json`.
2. Selecione o ambiente **raizes-nordeste-api (local)** (canto superior direito). A variável `baseUrl` já aponta para `http://127.0.0.1:8000/api/v1`; as variáveis de token começam vazias.
3. Rode `php artisan migrate:fresh --seed` e suba a API (`php artisan serve`).
4. **Execute primeiro as requisições da pasta *Auth***: cada *Login* guarda o token no ambiente (`token` = Gerente, `tokenCliente`, `tokenCliente2`, `tokenCozinha`). As demais requisições já usam essas variáveis em *Authorization → Bearer Token*. Se um token expirar (12 horas) ou der 401, rode o login de novo.
5. Execute as demais pastas **na ordem em que aparecem** (Sistema, Auth, Usuários, Erros, Catálogo, Estoque, Pedidos, Fidelidade, Auditoria). Alguns cenários dependem de pedidos criados antes (por exemplo, marcar pedido como pronto, nova tentativa de pagamento e cancelamento): por isso a ordem e o banco recém-semeado importam.
6. A simulação do gateway de pagamento usa o cabeçalho **`X-Mock-Pagamento`** (`APROVADO`, `RECUSADO` ou `TIMEOUT`), já preenchido nas requisições correspondentes.

**Cenários do plano de testes presentes na coleção**

| ID | Requisição | Resultado esperado |
|---|---|---|
| T01 | Auth / Login válido (T01) | 200 + token |
| T02 | Catálogo / Cardápio da unidade 1 (T02) | 200 + itens |
| T03 | Pedidos / Criar pedido (T03) | 201, pedido `EM_PREPARO` |
| T04 | Pedidos / Pagamento recusado (T04) | 201, pedido `CANCELADO` |
| T05 | Pedidos / Timeout do gateway (T05) | 201, pedido `PAGAMENTO_PENDENTE` |
| T06 | Pedidos / Marcar pedido como pronto (T06) | 200, status `PRONTO` |
| T07 | Pedidos / Filtrar pedidos por canal (T07) | 200 + lista filtrada |
| T08 | Estoque / Entrada de estoque (T08) | 201 + saldo atualizado |
| T09 | Fidelidade / Saldo de fidelidade (T09) | 200 + pontos |
| T10 | Auditoria / Consultar auditoria de pedido criado (T10) | 200 + registro da ação |
| T11 | Pedidos / Listar pedidos sem token (401) (T11) | 401 |
| T12 | Estoque / Estoque sem permissão (403) (T12) | 403 |
| T13 | Pedidos / canalPedido ausente (422) (T13) | 422 `CANAL_PEDIDO_INVALIDO` |
| T14 | Pedidos / Quantidade negativa (422) (T14) | 422 |
| T15 | Pedidos / Produto inexistente no pedido (404) (T15) | 404 |
| T16 | Pedidos / Estoque insuficiente no pedido (409) (T16) | 409 `ESTOQUE_INSUFICIENTE` |
| T17 | Pedidos / Transição de status inválida (409) (T17) | 409 `TRANSICAO_INVALIDA` |
| T18 | Fidelidade / Saldo sem consentimento (403) (T18) | 403 `CONSENTIMENTO_AUSENTE` |

A coleção tem ainda cenários adicionais (idempotência, nova tentativa de pagamento, cancelamento, resgate de pontos, perfis sem permissão).

## 9. Visão geral da solução

**Arquitetura em camadas** (`app/`): `Domain` (enums, modelos, contratos e exceções de regra), `Application` (casos de uso), `Infrastructure` (repositórios Eloquent, gateway de pagamento mock, auditoria) e `Http` (controllers, validações, resources, middleware e tratamento padronizado de erros). Diagramas em [`docs/diagramas/`](docs/diagramas/).

**Regras principais**

- **Canal do pedido (`canalPedido`)**: obrigatório (`APP`, `TOTEM`, `BALCAO`, `PICKUP`, `WEB`) e registrado no pedido; filtro `?canalPedido=` na listagem.
- **Status do pedido**: `AGUARDANDO_PAGAMENTO → EM_PREPARO → PRONTO → ENTREGUE`, com `PAGAMENTO_PENDENTE` (timeout do gateway) e `CANCELADO`. Transições inválidas retornam 409.
- **Pagamento mock**: aprovado → `EM_PREPARO`; recusado → `CANCELADO` com estoque devolvido; timeout → `PAGAMENTO_PENDENTE`, com nova tentativa em `POST /pedidos/{id}/pagamentos`. Nenhum pagamento real é feito.
- **Estoque**: baixa atômica na criação do pedido (sem saldo negativo) e estorno em cancelamento/recusa.
- **Idempotência**: cabeçalho `Idempotency-Key` evita pedidos duplicados em repetições.
- **Fidelidade (com consentimento)**: pontos por pedido pago, consulta de saldo/histórico e resgate simples (100 pontos = R$ 5,00).
- **Perfis**: `CLIENTE`, `ATENDENTE`, `COZINHA`, `GERENTE`, com escopo por unidade quando aplicável.
- **Erros padronizados**: `{ "erro": { "codigo", "mensagem", "detalhes", "caminho", "timestamp" } }`.
- **Paginação** das listagens: `?page=&limit=` → `{ "data": [], "meta": { "page", "limit", "total" } }`.

**LGPD e segurança**: senhas com hash (bcrypt), autenticação por token Bearer (Laravel Sanctum) com expiração, autorização por perfil, consentimento de fidelidade registrado com versão do termo, revogação do consentimento (remove dado opcional), exclusão de conta por **anonimização**, e **auditoria** das ações sensíveis (`GET /auditorias`, só Gerente), sem senhas, tokens ou dados de pagamento.

**Escopo**: promoções/campanhas estão **documentadas como regra** e carregadas no banco pelo seed, mas **não são aplicadas automaticamente** nesta versão (o roteiro pede ao menos a regra/documentação). Relatórios de vendas ficam como evolução futura.

## 10. Endpoints (resumo)

Prefixo `/api/v1`. Detalhes, exemplos e códigos de status no Swagger.

| Método e rota | Perfis |
|---|---|
| `GET /health` | público |
| `POST /auth/login` · `POST /auth/logout` | público · autenticado |
| `POST /usuarios` | público (CLIENTE); GERENTE para outros perfis |
| `GET /usuarios/me` | autenticado |
| `PATCH /usuarios/me/consentimento` · `DELETE /usuarios/me` | CLIENTE |
| `GET /unidades` · `GET /unidades/{id}/cardapio` | público |
| `POST /unidades` · `PUT /unidades/{id}` · `PUT /unidades/{id}/cardapio/{produtoId}` | GERENTE |
| `GET /produtos` · `GET /produtos/{id}` | público |
| `POST /produtos` · `PUT /produtos/{id}` · `DELETE /produtos/{id}` | GERENTE |
| `GET /estoque` | GERENTE, ATENDENTE |
| `POST /estoque/movimentos` | GERENTE |
| `POST /pedidos` | CLIENTE, ATENDENTE, GERENTE |
| `GET /pedidos` · `GET /pedidos/{id}` | autenticado (escopo por perfil) |
| `PATCH /pedidos/{id}/status` | COZINHA, ATENDENTE, GERENTE |
| `POST /pedidos/{id}/cancelar` · `POST /pedidos/{id}/pagamentos` | CLIENTE, ATENDENTE, GERENTE |
| `GET /fidelidade/saldo` · `GET /fidelidade/historico` | CLIENTE, GERENTE |
| `GET /auditorias` | GERENTE |

## 11. Estrutura do repositório

```
app/                    código da API (Domain, Application, Infrastructure, Http)
config/raizes.php       parâmetros do projeto (token, fidelidade, mock)
database/               migrations e seeders
docs/diagramas/         DER, casos de uso, classes, arquitetura e sequência
docs/postman/           coleção e ambiente do Postman
public/docs/            Swagger UI (index.html) e openapi.yaml
routes/api.php          rotas da API
tests/                  testes automatizados
```
