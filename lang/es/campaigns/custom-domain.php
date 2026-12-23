<?php

return [
    'dns'           => [
        'apex_note'     => 'Los subdominios como wiki.example.com funcionan con todos los proveedores de DNS. Los dominios raíz/apex requieren CNAME flattening o soporte ALIAS/ANAME de tu proveedor de DNS.',
        'instructions'  => 'Crea un registro CNAME con tu proveedor de DNS apuntando tu dominio a :target.',
        'title'         => 'Configuración de DNS',
    ],
    'errors'        => [
        'ineligible'    => 'Tu cuenta o campaña no cumple actualmente con todos los requisitos para un dominio personalizado.',
    ],
    'flash'         => [
        'removed'   => 'El dominio personalizado ha sido eliminado de esta campaña.',
        'requested' => 'Tu solicitud de dominio personalizado ha sido enviada y está pendiente de activación.',
    ],
    'form'          => [
        'domain_helper'     => 'Ingresa un subdominio o dominio sin https:// ni rutas (por ejemplo: wiki.example.com).',
        'domain_label'      => 'Nombre de dominio',
        'read_only_notice'  => 'Los dominios personalizados son de solo lectura para los visitantes. La edición y el inicio de sesión de miembros permanecen en la aplicación principal de Kanka.',
        'submit'            => 'Solicitar dominio personalizado',
        'title'             => 'Solicitar dominio personalizado',
        'update_submit'     => 'Actualizar dominio personalizado',
        'update_title'      => 'Actualizar dominio personalizado',
    ],
    'inactive'      => [
        'back_to_app'           => 'Ir a :app',
        'body'                  => 'El dominio personalizado :domain no está activo actualmente.',
        'dns_ok'                => 'Tu DNS apunta a los servidores de :app.',
        'not_active'            => 'Este dominio personalizado está activo y es elegible en la configuración de la campaña de :app.',
        'pending_activation'    => 'El equipo de :app ha activado tu dominio personalizado. Recibirás una notificación en cuanto esté en línea.',
        'title'                 => 'Dominio personalizado inactivo',
    ],
    'lead'          => 'Sirve tu campaña pública o no listada en tu propio dominio en modo de solo lectura.',
    'remove'        => [
        'description'   => 'Eliminar este dominio personalizado lo desconecta de esta campaña y libera tu espacio de suscriptor para otra campaña.',
        'submit'        => 'Eliminar dominio personalizado',
        'title'         => 'Eliminar dominio personalizado',
    ],
    'requirements'  => [
        'campaign_available'    => 'La campaña no tiene ya un dominio personalizado propiedad de otro suscriptor',
        'premium'               => 'La campaña tiene funciones Premium habilitadas',
        'single_campaign'       => 'Solo una campaña con dominio personalizado por suscriptor a la vez',
        'tier'                  => 'Suscripción Elemental activa',
        'title'                 => 'Requisitos',
        'visibility'            => 'La visibilidad de la campaña es Pública o No listada',
    ],
    'status'        => [
        'current_domain'    => 'Dominio configurado',
        'grace_warning'     => 'Este dominio personalizado está en período de gracia hasta el :date porque ya no se cumplen los requisitos de elegibilidad. Restablece la elegibilidad antes de esa fecha para evitar la suspensión.',
        'labels'            => [
            'active'    => 'Activo',
            'pending'   => 'Pendiente de activación',
            'suspended' => 'Suspendido',
        ],
        'owned_by_other'    => 'Este dominio personalizado es administrado actualmente por :user.',
        'private_warning'   => 'Esta campaña es actualmente privada. Los dominios personalizados solo sirven campañas públicas o no listadas.',
    ],
    'title'         => 'Dominio personalizado',
    'ui'            => [
        'open_in_app'   => 'Abrir en :app',
        'powered_by'    => 'Impulsado por :app',
    ],
    'validation'    => [
        'format'    => 'Por favor ingresa un nombre de dominio válido sin protocolos, puertos, rutas ni direcciones IP.',
        'reserved'  => 'Este dominio está reservado y no puede usarse como dominio personalizado.',
        'taken'     => 'Este dominio ya está en uso por otra campaña.',
    ],
];
