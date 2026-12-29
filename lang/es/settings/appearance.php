<?php

return [
    'actions'           => [
        'learn-more'    => 'Para más información sobre esta configuración, consulta nuestra documentación.',
        'save'          => 'Guardar ajustes',
    ],
    'campaign-switcher' => [
        'alphabetical'      => 'Orden alfabético (A-Z)',
        'date_created'      => 'Fecha de creación (la más antigua primero)',
        'date_joined'       => 'Fecha de incorporación ( la más antigua primero)',
        'r_alphabetical'    => 'Orden alfabético (Z-A)',
        'r_date_created'    => 'Fecha de creación (la más reciente primero)',
        'r_date_joined'     => 'Fecha de incorporación (la más reciente primero)',
    ],
    'dismissible'       => [
        'main'  => 'Controla el aspecto de Kanka. Ten en cuenta que las campañas pueden anular algunos de estos ajustes.',
    ],
    'editors'           => [
        'classic'   => 'Clásico (:name)',
        'helpers'   => [
            'feedback'      => 'Ayúdanos a mejorarlo dando tu opinión (2 min)',
            'legacy'        => 'El editor de texto heredado (TinyMCE) no admite menciones en dispositivos móviles, galerías de campaña u otras funciones avanzadas.',
            'summernote'    => 'Summernote es un editor antiguo con compatibilidad limitada con tablas. Con el tiempo se retirará y dejará de funcionar. Cambia al editor Moderno (Tiptap) para seguir recibiendo soporte.',
            'tiptap'        => 'Este es nuestro nuevo editor de texto experimental que se está trabajando activamente y se actualiza con regularidad. Aún no contiene todas las funciones a las que podrías estar acostumbrado.',
        ],
        'legacy'    => 'Legado (:name)',
        'tiptap'    => 'Experimental 2026',
    ],
    'entry-forms'       => [
        'helpers'   => [
            'legacy'    => 'Formulario clásico con pestañas y campos apilados.',
            'modern'    => 'Lienzo centrado en la escritura con una barra lateral compacta.',
        ],
        'legacy'    => 'Clásico',
        'modern'    => 'Moderno',
    ],
    'explore'           => [
        'grid'  => 'Cuadrícula (por defecto)',
        'table' => 'Tabla',
    ],
    'fields'            => [
        'campaign-order'        => 'Orden de la lista de campañas',
        'date-format'           => 'Formato de fechas',
        'editor'                => 'Editor de texto',
        'entity-explore'        => 'Lista de entidades',
        'entry-forms'           => 'Formularios de entradas',
        'mentions'              => 'Menciones al editar',
        'new-entity-workflow'   => 'Nuevo flujo de trabajo de entidades',
        'pagination'            => 'Resultados por página',
        'theme'                 => 'Tema preferido',
    ],
    'helpers'           => [
        'advanced-mentions'     => 'Al editar textos, controla si las menciones se muestran como el nombre de la entidad o como la mención avanzada.',
        'campaign-order'        => 'Cambia el orden en el que aparecen las campañas en el selector de campañas.',
        'date-format'           => 'Cuando esté disponible, controla el formato en el que se mostrarán las fechas del mundo real.',
        'editors'               => 'Cambia entre editores de texto al crear o editar campos de texto largos.',
        'entity-explore'        => 'Controla la forma en que se muestran las listas de entidades en las campañas.',
        'entry-forms'           => 'Prueba el diseño Moderno, que prioriza la escritura en las entradas estándar y personalizadas, o conserva los formularios Clásicos de siempre.',
        'new-entity-workflow'   => 'Controla la interfaz a la que se te dirige tras crear una nueva entidad.',
        'overridable'           => 'Cada campaña puede anular esta preferencia.',
        'pagination'            => 'Para las listas que abarcan varias páginas, define cuántas son visibles en cada página.',
        'theme'                 => 'Elige el aspecto que Kanka tendrá para ti.',
    ],
    'mentions'          => [
        'advanced'  => 'Mostrar menciones avanzadas :code',
        'default'   => 'Menciones como el nombre de la entidad',
        'preview'   => 'Conocí a :mention en la taberna',
    ],
    'nested'            => [],
    'success'           => 'Opciones de apariencia guardadas.',
    'values'            => [
        'pagination'        => ':amount resultados por página',
        'pagination-sub'    => ':amount (disponible para suscriptores)',
    ],
];
