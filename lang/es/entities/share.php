<?php

return [
    'buttons'   => [
        'copy'          => 'Copiar enlace',
        'make_public'   => 'Hacer pública la campaña',
    ],
    'fields'    => [
        'campaign_access'   => 'Configuración de campaña',
        'visibility_mode'   => 'Ajustar visibilidad',
    ],
    'helpers'   => [
        'campaign_access'               => 'Para compartir esto con el público, primero debes hacer público :campaign.',
        'entity_permissions_warning'    => 'Hacer público :campaign permite que cualquiera lo vea. Las entradas marcadas como privadas permanecen ocultas.',
        'hidden_explanation'            => ':campaign es público, pero esta entrada está actualmente oculta para los no miembros.',
        'hidden_unlisted_explanation'   => ':campaign no está listado; solo las personas con el enlace pueden encontrarlo.',
        'member-link'                   => 'Compartir esto solo con miembros',
        'private_explanation'           => 'Solo los miembros pueden acceder a esta entrada.',
        'public_explanation'            => 'Tanto :campaign como esta entrada son públicos. Cualquiera con el enlace puede verla.',
        'unlisted_explanation'          => ':campaign no está listado y esta entrada es visible. Cualquiera con el enlace puede verla.',
    ],
    'labels'    => [
        'member_link'   => 'Enlace solo para miembros',
        'public_link'   => 'Enlace público',
        'share_link'    => 'Enlace para compartir',
    ],
    'options'   => [
        'keep_private'          => 'Mantener campaña privada',
        'make_all_public'       => 'Mostrar todo :module a no miembros',
        'make_campaign_public'  => 'Hacer campaña pública',
        'make_entity_public'    => 'Mostrar :name a no miembros',
    ],
    'status'    => [
        'hidden'    => 'No visible para no miembros',
        'private'   => 'Esta campaña es privada',
        'public'    => 'Visible para no miembros',
        'unlisted'  => 'Visible para cualquiera con el enlace',
    ],
    'success'   => [
        'copied'            => '¡Enlace copiado al portapapeles!',
        'copied_members'    => 'Enlace solo para miembros copiado.',
        'copied_public'     => 'Enlace público copiado, cualquiera con el enlace puede ver la entrada.',
        'updated'           => 'Configuración de visibilidad actualizada exitosamente.',
    ],
    'title'     => 'Compartir entrada',
];
