<?php

return [
    // Validade do token de acesso (minutos).
    'token_minutos' => (int) env('RAIZES_TOKEN_MINUTOS', 720),

    // Regras do programa de fidelidade (parametrizáveis sem alterar código).
    'fidelidade' => [
        'pontos_por_real' => (int) env('RAIZES_PONTOS_POR_REAL', 1),
        'pontos_para_resgate' => (int) env('RAIZES_PONTOS_PARA_RESGATE', 100),
        'desconto_por_resgate' => (float) env('RAIZES_DESCONTO_POR_RESGATE', 5.00),
    ],

    // Permite simular o resultado do gateway pelo cabeçalho X-Mock-Pagamento
    // (somente em ambiente local e de testes).
    'mock_pagamento_por_cabecalho' => (bool) env('RAIZES_MOCK_CABECALHO', true),
];
