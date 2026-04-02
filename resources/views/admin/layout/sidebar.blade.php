<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    @php
        $currentRouteName = request()->route()->getName();
    @endphp
    <a href="{{ url('/admin')}}" class="brand-link" style="text-decoration: none;">
        <img src="{{ asset('/assets/images/admin_logo2.png') }}" alt="" class="brand-image img-circle admin-logo"
            style="border-radius: 0;">
        <span class="brand-text font-weight-light">{{ 'Multi Shop Platform'}}</span> 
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

                @if(auth()->user()?->role === \App\Utils\Constants::USER_TYPE_SUPER_ADMIN)
                    <li class="nav-item">
                        <a href="{{ route('auth-user.index') }}"
                            class="nav-link nav-tab {{ substr($currentRouteName, 0, 9) == 'auth-user' ? 'active' : '' }} log-book">
                            <i class="nav-icon fa fa-users" style="font-size: 0.8rem;"></i>
                            <p class="brand-text font-weight-light">Admins</p>
                        </a>
                    </li>
                @endif

                @can('viewAny', \App\Models\Shop::class)
                    <li class="nav-item">
                        <a href="{{ route('shop.index') }}"
                            class="nav-link nav-tab {{ substr($currentRouteName, 0, 4) == 'shop' ? 'active' : '' }}">
                            <i class="nav-icon fa fa-store" style="font-size: 0.8rem;"></i>
                            <p class="brand-text font-weight-light">Shops</p>
                        </a>
                    </li>
                @endcan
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
</script>
