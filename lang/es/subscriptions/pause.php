<?php

return [
    'actions'       => [
        'pause' => 'Pausar suscripción',
        'resume'=> 'Reanudar facturación ahora',
    ],
    'banner'        => [
        'body'  => 'La facturación de tu suscripción está pausada hasta el :date. Tus beneficios y Campañas Premium permanecen activos durante la pausa.',
        'title' => 'Suscripción pausada',
    ],
    'cancel_modal'  => [
        'helper'    => 'Mantén intactos tus beneficios y Campañas Premium mientras te tomas un descanso. La facturación se reanuda automáticamente después de tu pausa.',
        'month'     => ':count mes|:count meses',
        'title'     => '¿Prefieres tomarte un descanso?',
    ],
    'errors'        => [
        'ineligible'    => 'Tu suscripción no es elegible para pausarse en este momento.',
        'not_paused'    => 'Tu suscripción no está pausada actualmente.',
    ],
    'success'       => [
        'paused'    => 'Tu suscripción ahora está pausada y se reanudará automáticamente el :date.',
        'resumed'   => 'Se ha reanudado la facturación de tu suscripción.',
    ],
];
