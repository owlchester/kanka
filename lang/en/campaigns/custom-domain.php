<?php

return [
    'dns'           => [
        'apex_note'     => 'Subdomains such as wiki.example.com work with all DNS providers. Root/apex domains require CNAME flattening or ALIAS/ANAME support from your DNS provider.',
        'instructions'  => 'Create a CNAME record with your DNS provider pointing your domain to :target.',
        'title'         => 'DNS configuration',
    ],
    'errors'        => [
        'ineligible'    => 'Your account or campaign does not currently meet all custom domain requirements.',
    ],
    'flash'         => [
        'removed'   => 'The custom domain has been removed from this campaign.',
        'requested' => 'Your custom domain request has been submitted and is pending activation.',
    ],
    'form'          => [
        'domain_helper'     => 'Enter a subdomain or domain without https:// or paths (for example: wiki.example.com).',
        'domain_label'      => 'Domain name',
        'read_only_notice'  => 'Members can sign in via Kanka Auth to view and edit this campaign on your custom domain. Account settings and other campaigns remain on the main Kanka app.',
        'submit'            => 'Request custom domain',
        'title'             => 'Request custom domain',
        'update_submit'     => 'Update custom domain',
        'update_title'      => 'Update custom domain',
    ],
    'inactive'      => [
        'back_to_app'           => 'Go to :app',
        'body'                  => 'The custom domain :domain is not currently active.',
        'dns_ok'                => 'Your DNS is pointing to :app\'s servers.',
        'not_active'            => 'This custom domain is active and eligible in :app campaign settings.',
        'pending_activation'    => 'The :app team has activated your custom domain. You\'ll be notified as soon as it\'s live.',
        'title'                 => 'Custom domain inactive',
    ],
    'lead'          => 'Serve your campaign on your own domain with full member login and editing support.',
    'remove'        => [
        'description'   => 'Removing this custom domain disconnects it from this campaign and frees your subscriber slot for another campaign.',
        'submit'        => 'Remove custom domain',
        'title'         => 'Remove custom domain',
    ],
    'requirements'  => [
        'campaign_available'    => 'Campaign does not already have a custom domain owned by another subscriber',
        'premium'               => 'Campaign has Premium features enabled',
        'single_campaign'       => 'Only one custom domain campaign per subscriber at a time',
        'tier'                  => 'Active Elemental subscription',
        'title'                 => 'Requirements',
        'visibility'            => 'Campaign visibility is Public or Unlisted',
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
        'private_warning'   => 'This campaign is currently private. Custom domains only serve public or unlisted campaigns.',
    ],
    'title'         => 'Custom domain',
    'ui'            => [
        'open_in_app'   => 'Open in :app',
        'powered_by'    => 'Powered by :app',
    ],
    'validation'    => [
        'format'    => 'Please enter a valid domain name without protocols, ports, paths, or IP addresses.',
        'reserved'  => 'This domain is reserved and cannot be used as a custom domain.',
        'taken'     => 'This domain is already in use by another campaign.',
    ],
];
