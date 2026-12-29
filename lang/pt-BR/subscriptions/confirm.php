<?php

return [
    'actions'   => [
        'pay'       => 'Pagar :currency:amount agora',
        'subscribe' => 'Assinar por :currency:amount',
    ],
    'helpers'   => [
        'auto-renew'    => [
            'monthly'   => 'Sua assinatura é renovada automaticamente todo mês. Sua próxima data de cobrança é :date.',
            'yearly'    => 'Sua assinatura é renovada automaticamente a cada 12 meses. Sua próxima data de cobrança é :date.',
        ],
        'refund'        => 'Oferecemos uma política de reembolso de 14 dias, sem perguntas, para todas as assinaturas anuais. Basta nos enviar um e-mail para :email para iniciar o processo de reembolso.',
        'tiny'          => 'Obrigado por apoiar uma pequena equipe apaixonada pela construção de mundos.',
    ],
    'title'     => 'Assinatura :name',
];
