<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Models\BlockedEmailVerification;
use App\Models\FakeEmailDomain;
use App\Models\Shop;
use App\Models\WhitelistMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SpamMailSettingController extends Controller
{
    public function index(Shop $shop): View
    {
        $activeTab = trim((string) request()->query('tab', 'whitelist'));
        $allowedTabs = ['whitelist', 'blocked-domains', 'blocked-mails'];
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'whitelist';
        }

        $whitelistMails = WhitelistMail::query()
            ->orderByDesc('id')
            ->get();

        $fakeEmailDomains = FakeEmailDomain::query()
            ->orderByDesc('id')
            ->get();

        $blockedEmailVerifications = BlockedEmailVerification::query()
            ->where('shop_id', $shop->id)
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $shopRouteValue = AdminShopRouteId::encode($shop, Auth::user());

        return view('admin.spam-mail-setting.index', compact(
            'shop',
            'shopRouteValue',
            'activeTab',
            'whitelistMails',
            'fakeEmailDomains',
            'blockedEmailVerifications'
        ));
    }

    public function storeWhitelist(Request $request, Shop $shop): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc,dns', 'max:255'],
        ]);

        $normalizedEmail = strtolower(trim((string) $data['email']));

        WhitelistMail::query()->firstOrCreate([
            'email' => $normalizedEmail,
        ]);

        return redirect()
            ->route('admin.shop.spam-mail-setting.index', [
                AdminShopRouteId::encode($shop, Auth::user()),
                'tab' => 'whitelist',
            ])
            ->with('success', 'Whitelist mail saved successfully.');
    }

    public function destroyWhitelist(Shop $shop, WhitelistMail $whitelistMail): RedirectResponse
    {
        $whitelistMail->delete();

        return redirect()
            ->route('admin.shop.spam-mail-setting.index', [
                AdminShopRouteId::encode($shop, Auth::user()),
                'tab' => 'whitelist',
            ])
            ->with('success', 'Whitelist mail deleted successfully.');
    }

    public function storeBlockedDomain(Request $request, Shop $shop): RedirectResponse
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:255'],
        ]);

        $domain = strtolower(trim((string) $data['domain']));
        $domain = ltrim($domain, '@.');

        abort_if($domain === '', 422, 'Domain is required.');

        FakeEmailDomain::query()->updateOrCreate(
            ['domain' => $domain],
            ['is_active' => true]
        );

        return redirect()
            ->route('admin.shop.spam-mail-setting.index', [
                AdminShopRouteId::encode($shop, Auth::user()),
                'tab' => 'blocked-domains',
            ])
            ->with('success', 'Blocked domain saved successfully.');
    }

    public function toggleBlockedDomain(Shop $shop, FakeEmailDomain $fakeEmailDomain): RedirectResponse
    {
        $fakeEmailDomain->update([
            'is_active' => ! (bool) $fakeEmailDomain->is_active,
        ]);

        return redirect()
            ->route('admin.shop.spam-mail-setting.index', [
                AdminShopRouteId::encode($shop, Auth::user()),
                'tab' => 'blocked-domains',
            ])
            ->with('success', 'Blocked domain updated successfully.');
    }

    public function destroyBlockedDomain(Shop $shop, FakeEmailDomain $fakeEmailDomain): RedirectResponse
    {
        $fakeEmailDomain->delete();

        return redirect()
            ->route('admin.shop.spam-mail-setting.index', [
                AdminShopRouteId::encode($shop, Auth::user()),
                'tab' => 'blocked-domains',
            ])
            ->with('success', 'Blocked domain deleted successfully.');
    }
}

