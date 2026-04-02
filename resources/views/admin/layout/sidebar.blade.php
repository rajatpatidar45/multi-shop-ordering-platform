<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    @php
        $currentRouteName = request()->route()->getName();
        $campaign = request()->campaign ?? null;
        $campaign_slug = $campaign ? $campaign->slug : null;
        $showPrizeSimulation = config('services.general.prize_simulation') ?? false;
    @endphp
    <a href="{{ $campaign == null ? url('/admin') : url('admin/event')}}" class="brand-link" style="text-decoration: none;">
        <img src="{{ asset('/assets/images/admin_logo2.png') }}" alt="mivb logo" class="brand-image img-circle admin-logo"
            style="border-radius: 0;">
        <span class="brand-text font-weight-light">{{ $campaign == null ? 'Jumbo - Wheel APP V2' : $campaign->name }}</span> 
        </span>
    </a>
    <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

            @if (!Str::contains(request()->url(), 'event-view'))
                <li class="nav-item {{ substr($currentRouteName, 0, 11) == 'admin.index' ? 'active' : '' }}">
                    <a href="{{ route('dashboard.index') }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 9) == 'dashboard' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-dashboard"></i>
                        <p class="brand-text font-weight-light">Dashboard</p>
                    </a>
                </li>
                <li class="nav-item ">
                    <a href="{{ route('shop.index') }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 4) == 'shop' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-shop"></i>
                        <p class="brand-text font-weight-light">Shop</p>
                    </a>
                </li>

                <li class="nav-item ">
                    <a href="{{ route('event.index') }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 5) == 'event' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-calendar"></i>
                        <p class="brand-text font-weight-light">Event</p>
                    </a>
                </li>
                    
                <li class="nav-item">
                    <a href="{{ route('auth-user.index') }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 9) == 'auth-user' ? 'active' : '' }} log-book">
                        <i class="nav-icon fa fa-users" style="font-size: 0.8rem;"></i>

                    </a>
                </li>

                <li class="nav-item " id="customSettingsMenu">
                <a href="#"  class="nav nav-link text-color-aliceblue" onclick="toggleCustomDropdown(event)">
                  <i class="nav-icon fa fa-gear"></i>
                  <p class="brand-text font-weight-light">
                    Settings
                    <i class="right fas fa-angle-left" id="settingsArrow"></i>
                  </p>
                </a>
                <ul class="nav nav-treeview" id="settingsDropdown">
                    <li class="nav-item">
                        <a href="{{route('app_setting.log_activity')}}" class="nav-link  nav-tab  {{ substr($currentRouteName, 0, 24) == 'app_setting.log_activity' ? 'active' : ''  }} ">
                            <i class="nav-icon fas fa-book"></i>
                            <p>LogBook</p>
                        </a>
                    </li> 
                    @php
                        $active = (
                            Str::is('app_setting.validation.*', $currentRouteName) ||
                            Str::is('app_setting.restricted_emails.*', $currentRouteName) ||
                            Str::is('app_setting.temp-mail.*', $currentRouteName)
                        ) ? 'active' : '';
                    @endphp
                    <li class="nav-item">
                        <a href="{{route('app_setting.validation.index')}}" class="nav-link  nav-tab  {{ $active }}">
                            <i class="nav-icon fas fa-gear"></i>
                            <p>App Setting</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{route('app_setting.page_translation.index')}}" class="nav-link  nav-tab  {{ $currentRouteName == 'app_setting.page_translation.index' ? 'active' : ''  }} ">
                            <i class="nav-icon fas fa-language"></i>
                            <p>App SEO Title</p>
                        </a>
                    </li>
                </ul>
              </li>
            @endif

            @if (Str::contains(request()->url(), 'event-view'))
                @php
                    $campaign_slug = request()->campaign->slug;
                @endphp
                <li class="nav-item {{ substr($currentRouteName, 0, 10) == 'event.view' ? 'active' : '' }}">
                    <a href="{{ route('event.view',['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 10) == 'event.view' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-dashboard"></i>
                        <p class="brand-text font-weight-light">Dashboard</p>
                    </a>
                </li>
                <li class="nav-item ">
                    <a href="{{ route('category.index', ['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 8) == 'category' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-tags"></i>
                        <p class="brand-text font-weight-light">Category</p>
                    </a>
                </li>

                <li class="nav-item ">
                    <a href="{{ route('campaign.index', ['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 8) == 'campaign' ? 'active' : '' }}">
                        <i class="nav-icon  fas fa-bullhorn"></i>
                        <p class="brand-text font-weight-light">Campaign</p>
                    </a>
                </li>

                <li class="nav-item ">
                    <a href="{{ route('prize.index', ['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 5) == 'prize' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-trophy"></i>
                        <p class="brand-text font-weight-light">Prize</p>
                    </a>
                </li>

                <li class="nav-item ">
                    <a href="{{ route('stats.index', ['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0,5) == 'stats' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-chart-line"></i>
                        <p class="brand-text font-weight-light">Prize Stats</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('event.user.index', ['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 10) == 'event.user' ? 'active' : '' }}">
                        <i class="nav-icon fa fa-users"></i>
                        <p class="brand-text font-weight-light">Unique User</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{ route('event.winner.index',['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 12) == 'event.winner' ? 'active' : '' }}">
                        <i class="nav-icon fa fa-award"></i>
                        <p class="brand-text font-weight-light">Wins</p>
                    </a>
                </li>

                <li class="nav-item">
                    <a href="{{route('item.index',['campaign' => $campaign_slug])}}" class="nav-link  nav-tab {{ substr($currentRouteName, 0, 10) == 'item.index' ? 'active' : ''  }} ">
                        <i class="nav-icon fas fa-list-alt"></i>
                        <p class="brand-text font-weight-light">App Module</p>
                    </a>
                </li>

                <li class="nav-item">
                        <a href="{{route('event.setting',['campaign' => $campaign_slug])}}" class="nav-link  nav-tab  {{ substr($currentRouteName, 0, 14) == 'event.setting' ? 'active' : ''  }} ">
                            <i class="nav-icon fas fa fa-gear"></i>
                            <p class="brand-text font-weight-light">Event Settings</p>
                        </a>
                </li> 
                @if($showPrizeSimulation)
                 <li class="nav-item">
                    <a href="{{ route('simulation.index',['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 16) == 'simulation.index' ? 'active' : '' }}">
                        <i class="nav-icon fa fa-award"></i>
                        <p class="brand-text font-weight-light">Prize Simulation</p>
                    </a>
                </li>
                @endif

                <li class="nav-item ">
                    <a href="{{ route('event.mail-template',['campaign' => $campaign_slug]) }}"
                        class="nav-link nav-tab {{ substr($currentRouteName, 0, 19) == 'event.mail-template' ? 'active' : '' }}">
                        <i class="nav-icon  fa fa-envelope"></i>
                        <p class="brand-text font-weight-light">Mail Template</p>
                    </a>
                </li>
                 <li class="nav-item">
                        <a href="{{route('developer-section.create',['campaign' => $campaign_slug])}}" class="nav-link  nav-tab  {{ substr($currentRouteName, 0, 26) == 'developer-section.create' ? 'active' : ''  }} ">
                            <i class="nav-icon fas fa fa-code"></i>
                            <p class="brand-text font-weight-light">Developer Section</p>
                        </a>
                </li> 
            @endif
        </ul>
    </nav>
</aside>
<script>
    function toggleCustomDropdown(event) {
        event.preventDefault();
        event.stopPropagation();
        const menu = document.getElementById('customSettingsMenu');
        const arrow = document.getElementById('settingsArrow');
        const isOpen = menu.classList.contains('open');
        if (isOpen) {
            menu.classList.remove('open');
            arrow.classList.remove('fa-rotate-90');
        } else {
            menu.classList.add('open');
            arrow.classList.add('fa-rotate-90');
        }
    }

    // Auto-open if route is active
    document.addEventListener("DOMContentLoaded", function () {
        const currentUrl = window.location.href;
        const shouldOpen = [
            "{{ route('app_setting.log_activity') }}",
            "{{ route('app_setting.temp-mail.index') }}",
            "{{ route('app_setting.appSetting') }}",
            "{{route('app_setting.restricted_emails.index')}}",
            "{{route('app_setting.validation.index')}}",
            "{{route('app_setting.page_translation.index')}}"

        ].some(url => currentUrl.includes(url));
        if (shouldOpen) {
            const menu = document.getElementById('customSettingsMenu');
            const arrow = document.getElementById('settingsArrow');
            menu.classList.add('open');
            arrow.classList.add('fa-rotate-90');
        }
    });
</script>


