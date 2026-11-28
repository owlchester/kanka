<?php

return [
    'title' => 'Custom domain',
    'lead' => 'Serve your public or unlisted campaign on your own domain in read-only mode.',
    'status' => [
        'current_domain' => 'Configured domain',
        'grace_warning' => 'This custom domain is in a grace period until :date because eligibility requirements are no longer met. Restore eligibility before then to avoid suspension.',
        'private_warning' => 'This campaign is currently private. Custom domains only serve public or unlisted campaigns.',
        'owned_by_other' => 'This custom domain is currently managed by :user.',
        'labels' => [
            'pending' => 'Pending activation',
            'active' => 'Active',
            'suspended' => 'Suspended',
        ],
    ],
    'requirements' => [
        'title' => 'Requirements',
        'tier' => 'Active Elemental subscription',
        'premium' => 'Campaign has Premium features enabled',
        'visibility' => 'Campaign visibility is Public or Unlisted',
        'single_campaign' => 'Only one custom domain campaign per subscriber at a time',
        'campaign_available' => 'Campaign does not already have a custom domain owned by another subscriber',
    ],
    'form' => [
        'title' => 'Request custom domain',
        'update_title' => 'Update custom domain',
        'read_only_notice' => 'Custom domains are read-only for visitors. Editing and member logins remain on the main Kanka app.',
        'domain_label' => 'Domain name',
        'domain_helper' => 'Enter a subdomain or domain without https:// or paths (for example: wiki.example.com).',
        'submit' => 'Request custom domain',
        'update_submit' => 'Update custom domain',
    ],
    'dns' => [
        'title' => 'DNS configuration',
        'instructions' => 'Create a CNAME record with your DNS provider pointing your domain to :target.',
        'apex_note' => 'Subdomains such as wiki.example.com work with all DNS providers. Root/apex domains require CNAME flattening or ALIAS/ANAME support from your DNS provider.',
    ],
    'remove' => [
        'title' => 'Remove custom domain',
        'description' => 'Removing this custom domain disconnects it from this campaign and frees your subscriber slot for another campaign.',
        'submit' => 'Remove custom domain',
    ],
    'validation' => [
        'format' => 'Please enter a valid domain name without protocols, ports, paths, or IP addresses.',
        'reserved' => 'This domain is reserved and cannot be used as a custom domain.',
        'taken' => 'This domain is already in use by another campaign.',
    ],
    'errors' => [
        'ineligible' => 'Your account or campaign does not currently meet all custom domain requirements.',
    ],
    'flash' => [
        'requested' => 'Your custom domain request has been submitted and is pending activation.',
        'removed' => 'The custom domain has been removed from this campaign.',
    ],
    'ui' => [
        'open_in_app' => 'Open in :app',
        'powered_by' => 'Powered by :app',
    ],
    'inactive' => [
        'title' => 'Custom domain inactive',
        'body' => 'The custom domain :domain is not currently active.',
        'dns_ok' => 'Your DNS is pointing to :app\'s servers.',
        'pending_activation' => 'The :app team has activated your custom domain. You\'ll be notified as soon as it\'s live.',
        'not_active' => 'This custom domain is active and eligible in :app campaign settings.',
        'back_to_app' => 'Go to :app',
    ],
];
