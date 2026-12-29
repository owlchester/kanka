<?php

return [
    'actions'       => [
        'pause' => 'Pausar assinatura',
        'resume'=> 'Retomar cobrança agora',
    ],
    'banner'        => [
        'body'  => 'A cobrança de sua assinatura está pausada até :date. Seus benefícios e campanhas premium permanecem ativos durante a pausa.',
        'title' => 'Assinatura pausada',
    ],
    'cancel_modal'  => [
        'helper'    => 'Mantenha suas campanhas premium e benefícios intactos enquanto faz uma pausa. A cobrança será retomada automaticamente após a pausa.',
        'month'     => ':count mês|:count meses',
        'title'     => 'Prefere fazer uma pausa?',
    ],
    'errors'        => [
        'ineligible'    => 'Sua assinatura não pode ser pausada no momento.',
        'not_paused'    => 'Sua assinatura não está pausada no momento.',
    ],
    'success'       => [
        'paused'    => 'Sua assinatura está pausada e será retomada automaticamente em :date.',
        'resumed'   => 'A cobrança de sua assinatura foi retomada.',
    ],
];
