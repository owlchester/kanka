<?php

return [
    'dns'           => [
        'apex_note'     => 'Subdomains such as wiki.example.com work with all DNS providers. Root/apex domains require CNAME flattening or ALIAS/ANAME support from your DNS provider.',
        'instructions'  => 'Create a CNAME record with your DNS provider pointing your domain to :target.',
        'title'         => 'DNS configuration',
    ],
    'errors'        => [
        'ineligible'    => 'Your account or world does not currently meet all custom domain requirements.',
    ],
    'flash'         => [
        'removed'   => 'The custom domain has been removed from :campaign.',
        'requested' => 'Your custom domain request has been submitted and is pending activation.',
    ],
    'form'          => [
        'domain_helper'     => 'Enter a subdomain or domain without https:// or paths (for example: wiki.example.com).',
        'domain_label'      => 'Domain name',
        'read_only_notice'  => 'Members can sign in via Kanka Auth to view and edit this world on your custom domain. Account settings and other worlds remain on the main Kanka app.',
        'submit'            => 'Request custom domain',
        'title'             => 'Request custom domain',
        'update_submit'     => 'Update custom domain',
        'update_title'      => 'Update custom domain',
    ],
    'inactive'      => [
        'back_to_app'           => 'Go to :app',
        'body'                  => 'The custom domain :domain is not currently active.',
        'dns_ok'                => 'Your DNS is pointing to :app\'s servers.',
        'not_active'            => 'This custom domain is active and eligible in :app world settings.',
        'pending_activation'    => 'The :app team has activated your custom domain. You\'ll be notified as soon as it\'s live.',
        'title'                 => 'Custom domain inactive',
    ],
    'lead'          => 'Access your world on your own domain with full member login and editing support.',
    'remove'        => [
        'description'   => 'Removing this custom domain disconnects it from :campaign and frees your subscriber slot for another world.',
        'submit'        => 'Remove custom domain',
        'title'         => 'Remove custom domain',
    ],
    'requirements'  => [
        'campaign_available'    => 'World does not already have a custom domain owned by another subscriber',
        'premium'               => 'World has Premium features enabled',
        'single_campaign'       => 'Only one custom domain world per subscriber at a time',
        'tier'                  => 'Active Elemental subscription',
        'title'                 => 'Requirements',
        'visibility'            => 'World visibility is Public or Unlisted',
    ],
    'status'        => [
        'current_domain'    => 'Configured domain',
        'grace_warning'     => 'This custom domain is in a grace period until :date because eligibility requirements are no longer met. Restore eligibility before then to avoid suspension.',
        'labels'            => [
            'active'    => 'Active',
            'pending'   => 'Pending activation',
            'suspended' => 'Suspended',
        ],
        'owned_by_other'    => 'This custom domain is currently managed by :user.',
        'private_warning'   => 'This world is currently private. Custom domains only serve public or unlisted worlds.',
    ],
    'title'         => 'Custom domain',
    'ui'            => [
        'open_in_app'   => 'Open in :app',
        'powered_by'    => 'Powered by :app',
    ],
    'validation'    => [
        'format'    => 'Please enter a valid domain name without protocols, ports, paths, or IP addresses.',
        'reserved'  => 'This domain is reserved and cannot be used as a custom domain.',
        'taken'     => 'This domain is already in use by another world.',
    ],
];
