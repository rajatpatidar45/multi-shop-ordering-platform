<aside class="main-sidebar sidebar-dark-primary elevation-4">
    @php
        use App\AdminShopRouteId;
        use App\Utils\Constants;

        $currentRouteName = request()->route()?->getName() ?? '';
        $currentUser = auth()->user();
        $currentUserRole = strtolower(trim((string) ($currentUser?->role ?? '')));
        $isSuperAdmin = $currentUserRole === Constants::USER_TYPE_SUPER_ADMIN;
        $isShopAdmin = $currentUserRole === Constants::USER_TYPE_SHOP_ADMIN;
        $routeShop = request()->route('shop');
        $routeShopId = $routeShop instanceof \App\Models\Shop
            ? (int) $routeShop->id
            : (is_numeric($routeShop) ? (int) $routeShop : null);
        $assignedShopId = is_numeric($currentUser?->shop_id) ? (int) $currentUser->shop_id : null;
        $currentShop = $routeShop instanceof \App\Models\Shop
            ? $routeShop
            : ($routeShopId
                ? \App\Models\Shop::query()->find($routeShopId)
                : ($isShopAdmin
                    ? ($currentUser?->shop ?? ($assignedShopId ? \App\Models\Shop::query()->find($assignedShopId) : null))
                    : null));
        $selectedShopId = $currentShop?->id;
        $shopRouteValue = $currentShop ? AdminShopRouteId::encode($currentShop, $currentUser) : null;
        $dashboardRoute = $currentShop
            ? route('admin.shop.dashboard', $shopRouteValue)
            : route('dashboard.index');
        $categoryRoute = $currentShop
            ? route('admin.shop.category.index', $shopRouteValue)
            : route('category.index');
        $subCategoryRoute = $currentShop
            ? route('admin.shop.subcategory.index', $shopRouteValue)
            : route('subcategory.index');
        $productRoute = $currentShop
            ? route('admin.shop.product.index', $shopRouteValue)
            : route('product.index');
        $orderRoute = $currentShop
            ? route('admin.shop.order.index', $shopRouteValue)
            : route('order.index');
        $abuseUserEmailRoute = $currentShop
            ? route('admin.shop.abuse-user-email.index', $shopRouteValue)
            : route('abuse-user-email.index');
        $activityLogRoute = $currentShop
            ? route('admin.shop.activity-log.index', $shopRouteValue)
            : route('activity-log.index');
        $legalPageRoute = $currentShop
            ? route('admin.shop.legal-page.index', $shopRouteValue)
            : '#';
        $settingsRoute = $currentShop
            ? route('admin.shop.settings.edit', $shopRouteValue)
            : '#';
        $mailTemplateRoute = $currentShop
            ? route('admin.mail-template.index', $shopRouteValue)
            : '#';
        $spamMailSettingRoute = '#';
        if ($isSuperAdmin) {
            $spamSettingsShop = $currentShop;

            if (! $spamSettingsShop) {
                $requestedShopId = (int) request()->integer('shop_id');
                if ($requestedShopId > 0) {
                    $spamSettingsShop = \App\Models\Shop::query()
                        ->where('id', $requestedShopId)
                        ->where('is_active', true)
                        ->first();
                }
            }

            if (! $spamSettingsShop) {
                $spamSettingsShop = \App\Models\Shop::query()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->first();
            }

            if ($spamSettingsShop) {
                $spamMailSettingRoute = route(
                    'admin.shop.spam-mail-setting.index',
                    AdminShopRouteId::encode($spamSettingsShop, $currentUser)
                );
            }
        }
    @endphp

    <a href="{{ $dashboardRoute }}" class="brand-link" style="text-decoration: none; text-align: center;">
       <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="30" height="30" x="0" y="0" viewBox="0 0 96 96" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><g data-name="02-shop"><path d="M95.983 32H0v4a8 8 0 0 0 8 8h12a8 8 0 0 0 8-8 8 8 0 0 0 8 8h24a8 8 0 0 0 8-8 8 8 0 0 0 8 8h12a8 8 0 0 0 8-8v-4zM95.017 28 87.846 2.9A4 4 0 0 0 84 0H65.679l5.6 28zM30.321 0H12a4 4 0 0 0-3.846 2.9L.983 28h23.738zM57.521 0H38.479l-5.6 28h30.242zM76 48a11.953 11.953 0 0 1-8-3.063A11.953 11.953 0 0 1 60 48H36a11.953 11.953 0 0 1-8-3.063A11.953 11.953 0 0 1 20 48H8a11.922 11.922 0 0 1-4-.7V92a4 4 0 0 0 4 4h8V60a4 4 0 0 1 4-4h20a4 4 0 0 1 4 4v36h44a4 4 0 0 0 4-4V47.3a11.922 11.922 0 0 1-4 .7zm4 24a4 4 0 0 1-4 4H56a4 4 0 0 1-4-4V60a4 4 0 0 1 4-4h20a4 4 0 0 1 4 4z" fill="#ffffff" opacity="1" data-original="#000000" class=""></path></g></g></svg><br>
        <span class="brand-text font-weight-light">{{ $currentShop?->name ?: 'Multi Shop Platform' }}</span>
    </a>

    <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
            @if($isSuperAdmin)
                @include('admin.layout.sidebars.super-admin', [
                        'currentRouteName' => $currentRouteName,
                        'dashboardRoute' => $dashboardRoute,
                        'categoryRoute' => $categoryRoute,
                        'subCategoryRoute' => $subCategoryRoute,
                        'productRoute' => $productRoute,
                        'orderRoute' => $orderRoute,
                        'abuseUserEmailRoute' => $abuseUserEmailRoute,
                        'activityLogRoute' => $activityLogRoute,
                        'legalPageRoute' => $legalPageRoute,
                        'settingsRoute' => $settingsRoute,
                        'mailTemplateRoute' => $mailTemplateRoute,
                        'spamMailSettingRoute' => $spamMailSettingRoute,
                        'selectedShopId' => $selectedShopId,
                    ])
                @elseif($isShopAdmin)
                @include('admin.layout.sidebars.shop-admin', [
                        'currentRouteName' => $currentRouteName,
                        'dashboardRoute' => $dashboardRoute,
                        'categoryRoute' => $categoryRoute,
                        'subCategoryRoute' => $subCategoryRoute,
                        'productRoute' => $productRoute,
                        'orderRoute' => $orderRoute,
                        'abuseUserEmailRoute' => $abuseUserEmailRoute,
                        'activityLogRoute' => $activityLogRoute,
                        'legalPageRoute' => $legalPageRoute,
                        'settingsRoute' => $settingsRoute,
                        'mailTemplateRoute' => $mailTemplateRoute,
                    ])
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

        if (!menu || !arrow) {
            return;
        }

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
