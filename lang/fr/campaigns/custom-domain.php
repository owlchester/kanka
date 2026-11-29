<?php

return [
    'dns'           => [
        'apex_note'     => 'Les sous-domaines tels que wiki.example.com fonctionnent avec tous les fournisseurs DNS. Les domaines racine/apex nécessitent le CNAME flattening ou le support ALIAS/ANAME de ton fournisseur DNS.',
        'instructions'  => 'Crée un enregistrement CNAME chez ton fournisseur DNS pointant ton domaine vers :target.',
        'title'         => 'Configuration DNS',
    ],
    'errors'        => [
        'ineligible'    => 'Ton compte ou ta campagne ne remplit pas actuellement toutes les conditions pour un domaine personnalisé.',
    ],
    'flash'         => [
        'removed'   => 'Le domaine personnalisé a été supprimé de cette campagne.',
        'requested' => 'Ta demande de domaine personnalisé a été soumise et est en attente d\'activation.',
    ],
    'form'          => [
        'domain_helper'     => 'Saisis un sous-domaine ou un domaine sans https:// ni chemin (par exemple: wiki.example.com).',
        'domain_label'      => 'Nom de domaine',
        'read_only_notice'  => 'Les domaines personnalisés sont en lecture seule pour les visiteurs. L\'édition et la connexion des membres restent sur l\'application principale Kanka.',
        'submit'            => 'Demander un domaine personnalisé',
        'title'             => 'Demander un domaine personnalisé',
        'update_submit'     => 'Mettre à jour le domaine personnalisé',
        'update_title'      => 'Mettre à jour le domaine personnalisé',
    ],
    'inactive'      => [
        'back_to_app'           => 'Aller sur :app',
        'body'                  => 'Le domaine personnalisé :domain n\'est pas actif actuellement.',
        'dns_ok'                => 'Ton DNS pointe vers les serveurs de :app.',
        'not_active'            => 'Ce domaine personnalisé est actif et éligible dans les paramètres de campagne :app.',
        'pending_activation'    => 'L\'équipe :app a activé ton domaine personnalisé. Tu seras notifié dès qu\'il sera en ligne.',
        'title'                 => 'Domaine personnalisé inactif',
    ],
    'lead'          => 'Diffuse ta campagne publique ou non répertoriée sur ton propre domaine en mode lecture seule.',
    'remove'        => [
        'description'   => 'Supprimer ce domaine personnalisé le déconnecte de cette campagne et libère ton emplacement d’abonné pour une autre campagne.',
        'submit'        => 'Supprimer le domaine personnalisé',
        'title'         => 'Supprimer le domaine personnalisé',
    ],
    'requirements'  => [
        'campaign_available'    => 'La campagne n\'a pas déjà un domaine personnalisé appartenant à un autre abonné',
        'premium'               => 'La campagne a les fonctionnalités Premium activées',
        'single_campaign'       => 'Une seule campagne avec domaine personnalisé par abonné à la fois',
        'tier'                  => 'Abonnement Elemental actif',
        'title'                 => 'Conditions requises',
        'visibility'            => 'La visibilité de la campagne est Publique ou Non répertoriée',
    ],
    'status'        => [
        'current_domain'    => 'Domaine configuré',
        'grace_warning'     => 'Ce domaine personnalisé est en période de grâce jusqu\'au :date car les conditions d\'éligibilité ne sont plus remplies. Rétablis l\'éligibilité avant cette date pour éviter la suspension.',
        'labels'            => [
            'active'    => 'Actif',
            'pending'   => 'En attente d\'activation',
            'suspended' => 'Suspendu',
        ],
        'owned_by_other'    => 'Ce domaine personnalisé est actuellement géré par :user.',
        'private_warning'   => 'Cette campagne est actuellement privée. Les domaines personnalisés ne diffusent que les campagnes publiques ou non répertoriées.',
    ],
    'title'         => 'Domaine personnalisé',
    'ui'            => [
        'open_in_app'   => 'Ouvrir dans :app',
        'powered_by'    => 'Propulsé par :app',
    ],
    'validation'    => [
        'format'    => 'Veuillez saisir un nom de domaine valide sans protocole, port, chemin ni adresse IP.',
        'reserved'  => 'Ce domaine est réservé et ne peut pas être utilisé comme domaine personnalisé.',
        'taken'     => 'Ce domaine est déjà utilisé par une autre campagne.',
    ],
];
