<?php

return [
    'benefits'  => [
        'main'  => 'Inscreva-se no Kanka para desbloquear uploads de imagens mais altos, uma experiência sem anúncios, :boosters e :more. Usamos :stripe para lidar com todas as cobranças, sem informações de cartão de crédito armazenadas ou transitando por nossos servidores.',
        'more'  => 'mais recursos incríveis',
    ],
    'errors'    => [
        'grace'                 => 'Sua assinatura atual termina em :date, após o qual você pode assinar novamente.',
        'invalid_card_country'  => [
            'brl'   => 'Lamentamos, mas atualmente só aceitamos pagamentos em BRL para clientes com cartões de crédito brasileiros. Se você acha que isso é um engano, entre em contato conosco em :email.',
        ],
        'invalid_currency'      => 'Você tinha uma assinatura anteriormente em :old, impedindo que você tenha uma nova assinatura em :new. Por favor, troque sua moeda para :old, ou entre em contato conosco em :email se você deseja trocar moedas.',
        'legacy_paypal'         => 'Sua assinatura é gerenciada pelo nosso sistema antigo do PayPal e permanece ativa até :date. Você poderá assinar pelo Stripe após essa data. Nenhum dado será perdido.',
        'pending'               => 'Um pagamento de assinatura já está sendo processado. Verifique sua assinatura antes de tentar novamente. Se o problema persistir, entre em contato com o suporte.',
    ],
];
