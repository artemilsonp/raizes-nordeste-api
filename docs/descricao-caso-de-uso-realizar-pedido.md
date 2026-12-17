# Descrição de Feature: UC04 Realizar Pedido + UC06 Solicitar Pagamento

Texto para a seção 4.1 do PDF (descrição de feature obrigatória). Revise e ajuste com as suas palavras.

## Legendas sugeridas (padrão ABNT)

- Figura 1 – Diagrama de casos de uso do sistema Raízes do Nordeste. Fonte: o autor, 2026.
- Figura 2 – Diagrama Entidade-Relacionamento (DER). Fonte: o autor, 2026.
- Figura 3 – Diagrama de classes (visão de domínio). Fonte: o autor, 2026.
- Figura 4 – Arquitetura em camadas da API. Fonte: o autor, 2026.
- Figura 5 – Diagrama de sequência: Pedido → Pagamento externo (mock) → Atualização de status. Fonte: o autor, 2026.

## Identificação

| Item | Descrição |
|---|---|
| Casos de uso | UC04 Realizar pedido (inclui UC05 Validar estoque e UC06 Solicitar pagamento) |
| Atores | Cliente (App/Web/Totem), Atendente (Balcão), Sistema Externo de Pagamento (Gateway) |
| Objetivo | Registrar um pedido com itens de uma unidade, reservar estoque, solicitar o pagamento ao gateway e refletir o resultado no status do pedido |

## Pré-condições

1. O ator está autenticado (token válido) com perfil CLIENTE ou ATENDENTE.
2. A unidade informada existe e está ativa.
3. Os produtos informados constam no cardápio vigente da unidade.
4. O campo `canalPedido` é informado e pertence ao conjunto APP, TOTEM, BALCAO, PICKUP, WEB.

## Fluxo principal

1. O ator envia `POST /api/v1/pedidos` com `canalPedido`, `clienteId` (quando houver), `itens` e `formaPagamento`.
2. A API valida o token, o perfil e o payload.
3. O sistema verifica se já existe pedido com a mesma chave de idempotência. Se existir, devolve o pedido anterior sem duplicar.
4. Dentro de uma transação, o sistema confere o saldo de estoque da unidade para cada item (UC05).
5. O sistema congela o preço unitário de cada item, calcula subtotal, desconto de campanha (se aplicável) e total.
6. O sistema grava o pedido com status AGUARDANDO_PAGAMENTO, grava os itens e registra a saída de estoque.
7. O sistema confirma a transação e registra a auditoria "pedido.criado".
8. O sistema solicita o pagamento ao gateway (UC06), enviando valor e chave de idempotência.
9. O gateway responde APROVADO. O sistema grava o pagamento, muda o pedido para EM_PREPARO e acumula pontos de fidelidade se o cliente tiver consentimento.
10. A API responde 201 com o pedido, o status e o payload do pagamento ao canal de origem.

## Fluxos alternativos e exceções

| Código | Situação | Tratamento | Resposta |
|---|---|---|---|
| E1 | Token ausente ou inválido | Rejeita antes de qualquer processamento | 401 |
| E2 | Perfil sem permissão (ex.: COZINHA criando pedido) | Rejeita | 403 |
| E3 | `canalPedido` ausente ou inválido, quantidade negativa, formato inválido | Rejeita com erro padronizado | 422 |
| E4 | Produto ou unidade inexistente | Desfaz a transação | 404 |
| E5 | Estoque insuficiente | Desfaz a transação, nada é gravado | 409 |
| E6 | Pagamento recusado | Registra pagamento RECUSADO, pedido vai para CANCELADO e o estoque é estornado | 201 com status CANCELADO e motivo da recusa |
| E7 | Timeout ou falha do gateway | Registra pagamento TIMEOUT, pedido vai para PAGAMENTO_PENDENTE e permite nova tentativa com a mesma chave de idempotência | 201 com status PAGAMENTO_PENDENTE |
| E8 | Requisição repetida (mesma chave de idempotência) | Devolve o pedido existente | 200 |

## Pós-condições

- **Sucesso:** pedido persistido com itens e canal de origem, estoque da unidade reduzido, pagamento registrado, status EM_PREPARO, pontos acumulados (quando há consentimento) e auditoria gravada.
- **Falha (E4, E5):** nenhum dado de pedido é persistido.
- **Recusa (E6):** pedido preservado como CANCELADO para rastreabilidade, com estoque devolvido.
- **Timeout (E7):** pedido preservado como PAGAMENTO_PENDENTE, com estoque ainda reservado, até nova tentativa ou cancelamento.

## Regras de negócio

- **RN01:** `canalPedido` é obrigatório e fica registrado no pedido para consolidar vendas por canal.
- **RN02:** o preço do item é congelado no momento da venda; alterações posteriores no cardápio não mudam pedidos antigos.
- **RN03:** só é possível vender produto vigente no cardápio da unidade (cobre itens sazonais, como os juninos) e com saldo de estoque da própria unidade.
- **RN04:** a criação do pedido e a baixa de estoque ocorrem na mesma transação; ou acontecem juntas, ou nenhuma acontece.
- **RN05:** o pagamento é desacoplado. O sistema só solicita, recebe a resposta, registra e atualiza o status; nunca processa cartão.
- **RN06:** a idempotência evita pedido ou cobrança duplicados em caso de reenvio pelo app ou totem.
- **RN07:** pontos de fidelidade só são acumulados se `consentimento_fidelidade` for verdadeiro.
- **RN08:** transições de status válidas: AGUARDANDO_PAGAMENTO → EM_PREPARO → PRONTO → ENTREGUE; CANCELADO a partir de qualquer estado anterior a ENTREGUE. Transições fora dessa regra retornam 409.
- **RN09:** criação, mudança de status e cancelamento geram registro de auditoria.
