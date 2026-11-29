<?php

return [
    'actions'       => [
        'pause' => 'Mettre l\'abonnement en pause',
        'resume'=> 'Reprendre la facturation maintenant',
    ],
    'banner'        => [
        'body'  => 'La facturation de ton abonnement est en pause jusqu\'au :date. Tes avantages et campagnes Premium restent actifs pendant la pause.',
        'title' => 'Abonnement en pause',
    ],
    'cancel_modal'  => [
        'helper'    => 'Garde tes campagnes Premium et tes avantages intacts pendant ta pause. La facturation reprend automatiquement après la pause.',
        'month'     => ':count mois|:count mois',
        'title'     => 'Faire une pause à la place?',
    ],
    'errors'        => [
        'ineligible'    => 'Ton abonnement n\'est pas éligible à une mise en pause pour le moment.',
        'not_paused'    => 'Ton abonnement n\'est pas actuellement en pause.',
    ],
    'success'       => [
        'paused'    => 'Ton abonnement est maintenant en pause et reprendra automatiquement le :date.',
        'resumed'   => 'La facturation de ton abonnement a repris.',
    ],
];
