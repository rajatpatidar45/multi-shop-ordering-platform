<li class="nav-item">
    <a href="{{ $dashboardRoute }}"
        class="nav-link nav-tab {{ str_starts_with($currentRouteName, 'dashboard.') || str_contains($currentRouteName, 'admin.shop.dashboard') ? 'active' : '' }}">
        <i class="nav-icon fa fa-dashboard"></i>
        <p class="brand-text font-weight-light">Dashboard</p>
    </a>
</li>

@if(! $selectedShopId)
    <li class="nav-item">
        <a href="{{ route('auth-user.index') }}"
            class="nav-link nav-tab {{ substr($currentRouteName, 0, 9) === 'auth-user' ? 'active' : '' }}">
            <i class="nav-icon fa fa-users" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Admins</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('shop.index') }}"
            class="nav-link nav-tab {{ substr($currentRouteName, 0, 4) === 'shop' ? 'active' : '' }}">
            <i class="nav-icon fa fa-store" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Shops</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ $orderRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'order') ? 'active' : '' }}">
            <i class="nav-icon fa fa-shopping-bag" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Orders</p>
        </a>
    </li>

    <!-- <li class="nav-item">
        <a href="{{ $abuseUserEmailRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'abuse-user-email') ? 'active' : '' }}">
            <i class="nav-icon fa fa-shield" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Abuse User Email</p>
        </a>
    </li> -->

    <li class="nav-item">
        <a href="{{ $activityLogRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'activity-log') ? 'active' : '' }}">
            <i class="nav-icon fa fa-history" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Logbook</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('validation-message.index') }}"
            class="nav-link nav-tab {{ str_starts_with($currentRouteName, 'validation-message.') ? 'active' : '' }}">
            <i class="nav-icon fa fa-check-circle" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Validation Messages</p>
        </a>
    </li>
@else
    @php
        $isMainCategoryRoute = str_starts_with($currentRouteName, 'category.') || str_contains($currentRouteName, 'admin.shop.category.');
        $isSubCategoryRoute = str_starts_with($currentRouteName, 'subcategory.') || str_contains($currentRouteName, 'admin.shop.subcategory.');
        $isCategoryMenuOpen = $isMainCategoryRoute || $isSubCategoryRoute;
    @endphp
    <li class="nav-item has-treeview {{ $isCategoryMenuOpen ? 'menu-open' : '' }}">
        <a href="#" class="nav-link nav-tab {{ $isCategoryMenuOpen ? 'active' : '' }}">
            <i class="nav-icon fa fa-list" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">
                Categories
                <i class="right fa fa-angle-left"></i>
            </p>
        </a>
        <ul class="nav nav-treeview">
            <li class="nav-item">
                <a href="{{ $categoryRoute }}" class="nav-link nav-tab {{ $isMainCategoryRoute ? 'active' : '' }}">
                    <i class="fa fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                    <p>Main Categories</p>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ $subCategoryRoute }}" class="nav-link nav-tab {{ $isSubCategoryRoute ? 'active' : '' }}">
                    <i class="fa fa-circle nav-icon" style="font-size: 0.5rem;"></i>
                    <p>Subcategories</p>
                </a>
            </li>
        </ul>
    </li>

    <li class="nav-item">
        <a href="{{ $productRoute }}"
            class="nav-link nav-tab {{ str_starts_with($currentRouteName, 'product.') || str_contains($currentRouteName, 'admin.shop.product.') ? 'active' : '' }}">
            <i class="nav-icon fa fa-cubes" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Products</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ $orderRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'order') ? 'active' : '' }}">
            <i class="nav-icon fa fa-shopping-bag" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Orders</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ $mailTemplateRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'admin.mail-template') ? 'active' : '' }}">
            <i class="nav-icon fa fa-envelope" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Mail Templates</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ $settingsRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'admin.shop.settings') ? 'active' : '' }}">
            <i class="nav-icon fa fa-cog" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">App Setting</p>
        </a>
    </li>

    <!-- <li class="nav-item">
        <a href="{{ $abuseUserEmailRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'abuse-user-email') ? 'active' : '' }}">
            <i class="nav-icon fa fa-shield" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Abuse User Email</p>
        </a>
    </li> -->

    <li class="nav-item">
        <a href="{{ $activityLogRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'activity-log') ? 'active' : '' }}">
            <i class="nav-icon fa fa-history" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Activity Logs</p>
        </a>
    </li>

    <li class="nav-item">
        <a href="{{ route('validation-message.index') }}"
            class="nav-link nav-tab {{ str_starts_with($currentRouteName, 'validation-message.') ? 'active' : '' }}">
            <i class="nav-icon fa fa-check-circle" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Validation Messages</p>
        </a>
    </li>

    
    <li class="nav-item">
        <a href="{{ $legalPageRoute }}"
            class="nav-link nav-tab {{ str_contains($currentRouteName, 'legal-page') ? 'active' : '' }}">
            <i class="nav-icon fa fa-file-text" style="font-size: 0.8rem;"></i>
            <p class="brand-text font-weight-light">Legal Pages</p>
        </a>
    </li>
@endif
