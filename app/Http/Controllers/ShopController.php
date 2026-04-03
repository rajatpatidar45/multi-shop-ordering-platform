<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shop\StoreShopRequest;
use App\Http\Requests\Shop\UpdateShopRequest;
use App\Interfaces\ShopRepositoryInterface;
use App\Models\Shop;
use App\Services\ShopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function __construct(
        private readonly ShopRepositoryInterface $shopRepository,
        private readonly ShopService $shopService
    ) {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Shop::class);

        $shops = $this->shopRepository->forAdminList(Auth::user());

        return view('admin.shop.index', compact('shops'));
    }

    public function create(): View
    {
        $this->authorize('create', Shop::class);

        return view('admin.shop.create');
    }

    public function store(StoreShopRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->shopService->create($data);

        return redirect()->route('shop.index')->with('success', 'Shop created successfully.');
    }

    public function edit(Shop $shop): View
    {
        $this->authorize('update', $shop);

        return view('admin.shop.edit', compact('shop'));
    }

    public function update(UpdateShopRequest $request, Shop $shop): RedirectResponse
    {
        $data = $request->validated();

        $this->shopService->update($shop, $data, Auth::user());
        
        return redirect()->route('shop.index')->with('success', 'Shop updated successfully.');
    }

    public function destroy(Shop $shop): RedirectResponse
    {
        $this->authorize('delete', $shop);

        $this->shopService->delete($shop);

        return redirect()->route('shop.index')->with('success', 'Shop deleted successfully.');
    }

    public function toggleStatus(Shop $shop): JsonResponse
    {
        $this->authorize('update', $shop);

        $shop = $this->shopService->toggleStatus($shop, Auth::user());

        return response()->json([
            'message' => 'Shop status updated successfully.',
            'is_active' => (bool) $shop->is_active,
            'label' => $shop->is_active ? 'Active' : 'Inactive',
        ]);
    }
}
