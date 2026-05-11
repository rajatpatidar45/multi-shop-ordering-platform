<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Interfaces\CategoryRepositoryInterface;
use App\Interfaces\ProductRepositoryInterface;
use App\Interfaces\ShopRepositoryInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\SubCategory;
use App\Services\ProductPersistService;
use App\Services\ProductService;
use App\Utils\Constants;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly ShopRepositoryInterface $shopRepository,
        private readonly ProductService $productService,
        private readonly ProductPersistService $productPersistService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $user = Auth::user();
        $selectedShopId = (int) $request->integer('shop_id');
        $selectedCategoryId = (int) $request->integer('category_id');
        $selectedSubCategoryId = (int) $request->integer('subcategory_id');
        $search = trim((string) $request->string('search'));
        $selectedStatus = trim((string) $request->string('status'));
        $dashboardFilter = trim((string) $request->string('dashboard_filter'));
        $products = $this->productRepository->forAdminList(
            $user,
            $selectedShopId ?: null,
            $selectedCategoryId ?: null,
            $selectedSubCategoryId ?: null,
            $search !== '' ? $search : null,
            $selectedStatus !== '' ? $selectedStatus : null,
            $dashboardFilter !== '' ? $dashboardFilter : null
        );
        $shops = $this->shopRepository->active();
        $categories = $this->categoryRepository->forAdminList($user, $selectedShopId ?: null);
        $subcategories = $this->subcategoriesForUser($user, $selectedShopId ?: null, $selectedCategoryId ?: null);
        $currentShop = null;
        $isContextShop = false;
        $isPreviewOnly = true;

        return view('admin.product.index', compact(
            'products',
            'shops',
            'categories',
            'subcategories',
            'selectedShopId',
            'selectedCategoryId',
            'selectedSubCategoryId',
            'search',
            'selectedStatus',
            'dashboardFilter',
            'currentShop',
            'isContextShop',
            'isPreviewOnly'
        ));
    }

    public function indexByShop(Request $request, Shop $shop): View
    {
        $this->authorize('viewAny', Product::class);
        $this->ensureShopContextAccess($shop);

        $user = Auth::user();
        $selectedCategoryId = (int) $request->integer('category_id');
        $selectedSubCategoryId = (int) $request->integer('subcategory_id');
        $search = trim((string) $request->string('search'));
        $selectedStatus = trim((string) $request->string('status'));
        $dashboardFilter = trim((string) $request->string('dashboard_filter'));
        $products = $this->productRepository->forAdminList(
            $user,
            (int) $shop->id,
            $selectedCategoryId ?: null,
            $selectedSubCategoryId ?: null,
            $search !== '' ? $search : null,
            $selectedStatus !== '' ? $selectedStatus : null,
            $dashboardFilter !== '' ? $dashboardFilter : null
        );
        $shops = $this->shopRepository->active();
        $categories = Category::query()->where('shop_id', $shop->id)->orderBy('sort_order')->get();
        $subcategories = $this->subcategoriesForUser($user, (int) $shop->id, $selectedCategoryId ?: null);
        $selectedShopId = (int) $shop->id;
        $currentShop = $shop;
        $isContextShop = true;
        $isPreviewOnly = true;

        return view('admin.product.index', compact(
            'products',
            'shops',
            'categories',
            'subcategories',
            'selectedShopId',
            'selectedCategoryId',
            'selectedSubCategoryId',
            'search',
            'selectedStatus',
            'dashboardFilter',
            'currentShop',
            'isContextShop',
            'isPreviewOnly'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        $user = Auth::user();
        $shops = $this->shopRepository->active();
        $subcategories = $this->subcategoriesForUser($user);
        $currentShop = null;
        $isContextShop = false;
        $isPreviewOnly = true;
        $product = null;
        $formAction = route('product.store');
        $placeholderShop = $user && $user->role === Constants::USER_TYPE_SHOP_ADMIN && $user->shop_id
            ? Shop::query()->with('appSettings')->find((int) $user->shop_id)
            : null;
        $productPlaceholderImageUrl = $this->resolveProductPlaceholderImageUrl($placeholderShop);

        return view('admin.product.create', compact('shops', 'subcategories', 'currentShop', 'isContextShop', 'isPreviewOnly', 'product', 'formAction', 'productPlaceholderImageUrl'));
    }

    public function createForShop(Shop $shop): View
    {
        $this->authorize('create', Product::class);
        $this->ensureShopContextAccess($shop);

        $shops = $this->shopRepository->active();
        $subcategories = SubCategory::query()->where('shop_id', $shop->id)->with('category')->orderBy('sort_order')->get();
        $currentShop = $shop;
        $isContextShop = true;
        $isPreviewOnly = true;
        $product = null;
        $formAction = route('admin.shop.product.store', AdminShopRouteId::encode($shop, Auth::user()));
        $productPlaceholderImageUrl = $this->resolveProductPlaceholderImageUrl($shop);

        return view('admin.product.create', compact('shops', 'subcategories', 'currentShop', 'isContextShop', 'isPreviewOnly', 'product', 'formAction', 'productPlaceholderImageUrl'));
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        $shops = $this->shopRepository->active();
        $subcategories = SubCategory::query()->where('shop_id', $product->shop_id)->with('category')->orderBy('sort_order')->get();
        $product->load('optionGroups.values');
        $currentShop = null;
        $isContextShop = false;
        $isPreviewOnly = true;
        $formAction = route('product.update', $product);
        $productPlaceholderImageUrl = $this->resolveProductPlaceholderImageUrl($product->shop);

        return view('admin.product.edit', compact('shops', 'subcategories', 'currentShop', 'isContextShop', 'isPreviewOnly', 'product', 'formAction', 'productPlaceholderImageUrl'));
    }

    public function show(Product $product): View
    {
        $this->authorize('view', $product);

        $product->load('shop', 'subCategory.category', 'optionGroups.values');
        $currentShop = null;
        $isContextShop = false;

        return view('admin.product.show', compact('product', 'currentShop', 'isContextShop'));
    }

    public function editForShop(Shop $shop, Product $product): View
    {
        $this->authorize('update', $product);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $product->shop_id !== (int) $shop->id, 404);

        $shops = $this->shopRepository->active();
        $subcategories = SubCategory::query()->where('shop_id', $shop->id)->with('category')->orderBy('sort_order')->get();
        $product->load('optionGroups.values');
        $currentShop = $shop;
        $isContextShop = true;
        $isPreviewOnly = true;
        $formAction = route('admin.shop.product.update', [AdminShopRouteId::encode($shop, Auth::user()), $product]);
        $productPlaceholderImageUrl = $this->resolveProductPlaceholderImageUrl($shop);

        return view('admin.product.edit', compact('shops', 'subcategories', 'currentShop', 'isContextShop', 'isPreviewOnly', 'product', 'formAction', 'productPlaceholderImageUrl'));
    }

    private function resolveProductPlaceholderImageUrl(?Shop $shop): string
    {
        $dynamicPlaceholder = $shop?->productPlaceholderImageUrl()
            ?? $shop?->seoOgImageUrl()
            ?? $shop?->hero_banner_url;

        if (filled($dynamicPlaceholder)) {
            return (string) $dynamicPlaceholder;
        }

        return "data:image/svg+xml;base64," . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="220" viewBox="0 0 320 220">'
            . '<rect width="320" height="220" fill="#f3f4f6"/>'
            . '<path d="M105 145l32-38 24 28 22-18 32 28H105z" fill="#cbd5e1"/>'
            . '<circle cx="132" cy="86" r="14" fill="#d1d5db"/>'
            . '<text x="160" y="185" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" fill="#6b7280">No Image</text>'
            . '</svg>'
        );
    }

    public function showForShop(Shop $shop, Product $product): View
    {
        $this->authorize('view', $product);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $product->shop_id !== (int) $shop->id, 404);

        $product->load('shop', 'subCategory.category', 'optionGroups.values');
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.product.show', compact('product', 'currentShop', 'isContextShop'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->productPersistService->create($request->validated(), Auth::user());

        return redirect()->route('product.index')->with('success', 'Product created successfully.');
    }

    public function storeForShop(StoreProductRequest $request, Shop $shop): RedirectResponse
    {
        $this->ensureShopContextAccess($shop);

        $this->productPersistService->create($request->validated(), Auth::user());

        return redirect()->route('admin.shop.product.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Product created successfully.');
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->productPersistService->update($product, $request->validated(), Auth::user());

        return redirect()->route('product.index')->with('success', 'Product updated successfully.');
    }

    public function updateForShop(UpdateProductRequest $request, Shop $shop, Product $product): RedirectResponse
    {
        $this->ensureShopContextAccess($shop);
        abort_if((int) $product->shop_id !== (int) $shop->id, 404);

        $this->productPersistService->update($product, $request->validated(), Auth::user());

        return redirect()->route('admin.shop.product.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $this->productPersistService->delete($product);

        return redirect()->route('product.index')->with('success', 'Product deleted successfully.');
    }

    public function toggleStatus(Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $product = $this->productPersistService->toggleStatus($product, Auth::user());

        return response()->json([
            'message' => 'Product status updated successfully.',
            'is_active' => (bool) $product->is_active,
            'label' => $product->is_active ? 'Active' : 'Inactive',
        ]);
    }

    public function destroyForShop(Shop $shop, Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $product->shop_id !== (int) $shop->id, 404);

        $this->productPersistService->delete($product);

        return redirect()->route('admin.shop.product.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Product deleted successfully.');
    }

    public function toggleStatusForShop(Shop $shop, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $this->ensureShopContextAccess($shop);
        abort_if((int) $product->shop_id !== (int) $shop->id, 404);

        $product = $this->productPersistService->toggleStatus($product, Auth::user());

        return response()->json([
            'message' => 'Product status updated successfully.',
            'is_active' => (bool) $product->is_active,
            'label' => $product->is_active ? 'Active' : 'Inactive',
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $data = $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'required|integer|exists:products,id',
            'shop_id' => 'nullable|integer|exists:shops,id',
            'subcategory_id' => 'nullable|integer|exists:sub_categories,id',
        ]);

        $this->productService->reorder(
            $data['product_ids'],
            Auth::user(),
            $data['shop_id'] ?? null,
            $data['subcategory_id'] ?? null
        );

        return response()->json(['message' => 'Product order updated successfully.']);
    }

    public function reorderForShop(Request $request, Shop $shop): JsonResponse
    {
        $this->authorize('create', Product::class);
        $this->ensureShopContextAccess($shop);

        $data = $request->validate([
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'required|integer|exists:products,id',
            'subcategory_id' => 'nullable|integer|exists:sub_categories,id',
        ]);

        $this->productService->reorder(
            $data['product_ids'],
            Auth::user(),
            (int) $shop->id,
            $data['subcategory_id'] ?? null
        );

        return response()->json(['message' => 'Product order updated successfully.']);
    }

    private function subcategoriesForUser($user, ?int $shopId = null, ?int $categoryId = null)
    {
        $query = SubCategory::query()->with('category')->orderBy('sort_order');

        if ($user->role === Constants::USER_TYPE_SHOP_ADMIN) {
            $query->where('shop_id', $user->shop_id);
        } elseif ($shopId) {
            $query->where('shop_id', $shopId);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        return $query->get();
    }

    private function ensureShopContextAccess(Shop $shop): void
    {
        $user = Auth::user();

        if ($user->role === Constants::USER_TYPE_SUPER_ADMIN) {
            return;
        }

        abort_unless(
            $user->role === Constants::USER_TYPE_SHOP_ADMIN && (int) $user->shop_id === (int) $shop->id,
            403,
            'You are not allowed to access this shop.'
        );
    }
}
