@php /** @var \App\Models\Campaign $campaign */ @endphp
<aside class="main-sidebar main-sidebar-placeholder z-840 flex flex-col transition-all duration-150 @can('member', $campaign)main-sidebar-member @else main-sidebar-public @endif" @if ($campaign->image) style="--sidebar-placeholder: url('{{ Img::for($campaign->image)->crop(240, 144)->url() }}')" @endif>
    @include('layouts.sidebars._campaign')

    @include('layouts.sidebars._actions')

    <section class="sidebar grow">
        <ul class="sidebar-menu overflow-hidden whitespace-no-wrap list-none m-0 p-0">
            <li class="px-2 section-dashboard">
                <x-sidebar.element
                    :url="route('dashboard', [$campaign])"
                    icon="fa-duotone fa-house"
                    :text="__('sidebar.dashboard')"
                ></x-sidebar.element>
            </li>
            <li class="px-2 section-overview {{ $active('overview') }}">
                <x-sidebar.element
                    :url="route('overview', [$campaign])"
                    icon="fa-duotone fa-block"
                    :text="__('crud.tabs.overview')"
                ></x-sidebar.element>
            </li>
            @can('update', $campaign)
                <li class="px-2 section-overview {{ $active('recovery') }}">
                    <x-sidebar.element
                        :url="route('recovery', [$campaign])"
                        icon="fa-duotone fa-trash-restore"
                        :text="__('campaigns.show.tabs.recovery')"
                        premium
                    ></x-sidebar.element>
                </li>
            @endcan
            @if (config('limits.campaigns.premium'))
            <li class="px-2 section-achievements {{ $active('achievements') }}">
                <x-sidebar.element
                    :url="route('campaign.achievements', [$campaign])"
                    icon="fa-duotone fa-trophy"
                    :text="__('campaigns.show.tabs.achievements')"
                    premium
                ></x-sidebar.element>
            </li>
            @endif
            <li class="px-2 section-stats {{ $active('stats') }}">
                <x-sidebar.element
                    :url="route('campaign.stats', [$campaign])"
                    icon="fa-duotone fa-bars"
                    :text="__('campaigns.show.tabs.stats')"
                ></x-sidebar.element>
            </li>
            @if (auth()->check() && (auth()->user()->can('members', $campaign) || auth()->user()->can('applications', $campaign) || auth()->user()->can('roles', $campaign)))
                <li class="section-management pt-4">
                    <x-sidebar.section :text="__('campaigns.show.tabs.management')" />
                    <ul class="sidebar-submenu list-none p-0 m-0">
                        @can('members', $campaign)
                            <li class="px-2 section-members {{ $active('campaign_users') }}">
                                <x-sidebar.element
                                    :url="route('campaign_users.index', [$campaign])"
                                    icon="fa-duotone fa-users"
                                    :text="__('campaigns.show.tabs.members')"
                                ></x-sidebar.element>
                            </li>
                        @endif
                        @can('roles', $campaign)
                            <li class="px-2 section-roles {{ $active('campaign_roles') }}">
                                <x-sidebar.element
                                    :url="route('campaign_roles.index', [$campaign])"
                                    icon="fa-duotone fa-user-shield"
                                    :text="__('campaigns.show.tabs.roles')"
                                ></x-sidebar.element>
                            </li>
                        @endif
                        @can('applications', $campaign)
                            <li class="px-2 section-applications {{ $active('applications') }}">
                                <x-sidebar.element
                                    :url="route('applications.index', [$campaign])"
                                    icon="fa-duotone fa-inbox"
                                    :text="__('campaigns/applications.title')"
                                ></x-sidebar.element>
                            </li>
                        @endif
                    </ul>
                </li>
            @endif

            <li class="section-customisation pt-4">
                <x-sidebar.section :text="__('campaigns.show.tabs.customisation')" />
                <ul class="sidebar-submenu list-none p-0 m-0">

                    @can('setting', $campaign)
                        <li class="px-2 section-modules {{ $active(['modules', 'entity_types']) }}">
                            <x-sidebar.element
                                :url="route('campaign.modules', [$campaign])"
                                icon="fa-duotone fa-floppy-disks"
                                :text="__('campaigns/categories.tab')"
                            ></x-sidebar.element>
                        </li>
                    @endcan
                    @can('update', $campaign)
                        <li class="px-2 section-defaults {{ $active('campaign-defaults') }}">
                            <x-sidebar.element
                                :url="route('campaign-defaults', [$campaign])"
                                icon="fa-duotone fa-sliders"
                                :text="__('campaigns.show.tabs.defaults')"
                                premium
                            ></x-sidebar.element>
                        </li>
                    @endif
                    @if (config('limits.campaigns.premium'))
                    @can('member', $campaign)
                    <li class="px-2 section-placeholders {{ $active('placeholder-images') }}">
                        <x-sidebar.element
                            :url="route('campaign.default-images', [$campaign])"
                            icon="fa-duotone fa-image"
                            :text="__('campaigns/default-images.title')"
                            premium
                        ></x-sidebar.element>
                    </li>
                    @endcan


                    @can('update', $campaign)
                        <li class="px-2 section-styles {{ $active(['campaign_styles', 'theme-builder']) }}">
                            <x-sidebar.element
                                :url="route('campaign_styles.index', [$campaign])"
                                icon="fa-duotone fa-palette"
                                :text="__('campaigns.show.tabs.styles')"
                                premium
                            ></x-sidebar.element>
                        </li>
                    @endif

                    @if(config('marketplace.enabled'))
                        <li class="px-2 section-plugins {{ $active('plugins') }}">
                            <x-sidebar.element
                                :url="route('campaign_plugins.index', [$campaign])"
                                icon="fa-duotone fa-puzzle-piece"
                                :text="__('campaigns.show.tabs.plugins')"
                                premium
                            ></x-sidebar.element>
                        </li>
                    @endif
                    @can('update', $campaign)
                        <li class="px-2 section-sidebar {{ $active('sidebar-setup') }}">
                            <x-sidebar.element
                                :url="route('campaign-sidebar', [$campaign])"
                                icon="fa-duotone fa-bars-staggered"
                                :text="__('campaigns.show.tabs.sidebar')"
                                premium
                            ></x-sidebar.element>
                        </li>
                    @endif
                    @if (config('domains.custom.enabled'))
                        @can('customDomain', $campaign)
                            <li class="px-2 section-custom-domain {{ $active('custom-domain') }}">
                                <x-sidebar.element
                                    :url="route('campaign.custom-domain', [$campaign])"
                                    icon="fa-duotone fa-globe"
                                    :text="__('campaigns.show.tabs.custom-domain')"
                                    premium
                                ></x-sidebar.element>
                            </li>
                        @endcan
                    @endif
                    @endif
                </ul>
            </li>

            @can('update', $campaign)
                <li class="section-management pt-4">
                    <x-sidebar.section :text="__('campaigns.show.tabs.data')" />
                    <ul class="sidebar-submenu list-none p-0 m-0">
                        <li class="px-2 section-export {{ $active('campaign-export') }}">
                            <x-sidebar.element
                                :url="route('campaign.export', [$campaign])"
                                icon="fa-duotone fa-download"
                                :text="__('campaigns.show.tabs.export')"
                            ></x-sidebar.element>
                        </li>
                        @if (config('limits.campaigns.premium'))
                        <li class="px-2 section-import {{ $active('campaign-import') }}">
                            <x-sidebar.element
                                :url="route('campaign.import', [$campaign])"
                                icon="fa-duotone fa-upload"
                                :text="__('campaigns.show.tabs.import')"
                            ></x-sidebar.element>
                        </li>
                        @can('webhooks', $campaign)
                            <li class="px-2 section-webhooks {{ $active('webhooks') }}">
                                <x-sidebar.element
                                    :url="route('webhooks.index', [$campaign])"
                                    icon="fa-duotone fa-webhook"
                                    :text="__('campaigns.show.tabs.webhooks')"
                                    premium
                                ></x-sidebar.element>
                            </li>
                        @endif
                        @can('logs', $campaign)
                            <li class="px-2 section-logs {{ $active('logs') }}">
                                <x-sidebar.element
                                    :url="route('campaign.logs', [$campaign])"
                                    icon="fa-duotone fa-history"
                                    :text="__('campaigns/logs.title')"
                                ></x-sidebar.element>
                            </li>
                        @endif
                        @endif
                    </ul>
                </li>
            @endif

            @can('roles', $campaign)
                <li class="section-management pt-4">
                    <x-sidebar.section :text="__('campaigns.show.tabs.danger')" />
                    <ul class="sidebar-submenu list-none p-0 m-0">
                        <li class="px-2 section-deletion {{ $active('deletion') }}">
                            <x-sidebar.element
                                :url="route('campaign.delete', [$campaign])"
                                icon="fa-duotone fa-radiation"
                                :text="__('campaigns.show.tabs.deletion')"
                            ></x-sidebar.element>
                        </li>
                    </ul>
                </li>
            @endcan
        </ul>
    </section>

    @include('layouts.sidebars._user')
</aside>
