<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Http\Requests\SubCategory\StoreSubCategoryRequest;
use App\Http\Requests\SubCategory\UpdateSubCategoryRequest;
use App\Interfaces\CategoryRepositoryInterface;
use App\Interfaces\SubCategoryRepositoryInterface;
use App\Models\Category;
use App\Models\Shop;
use App\Models\SubCategory;
use App\Services\SubCategoryService;
use App\Utils\Constants;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class SubCategoryController extends Controller
{
    public function __construct(
        private readonly SubCategoryRepositoryInterface $subCategoryRepository,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly SubCategoryService $subCategoryService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SubCategory::class);

        $user = Auth::user();
        $selectedShopId = (int) $request->integer('shop_id');
        $selectedCategoryId = (int) $request->integer('category_id');
        $search = trim((string) $request->string('search'));
        $subcategories = $this->subCategoryRepository->forAdminList(
            $user,
            $selectedShopId ?: null,
            $selectedCategoryId ?: null,
            $search !== '' ? $search : null
        );
        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $categories = $this->categoryRepository->forAdminList($user, $selectedShopId ?: null);
        $currentShop = null;
        $isContextShop = false;

        return view('admin.subcategory.index', compact('subcategories', 'shops', 'categories', 'selectedShopId', 'selectedCategoryId', 'search', 'currentShop', 'isContextShop'));
    }

    public function indexByShop(Shop $shop): View
    {
        $this->authorize('viewAny', SubCategory::class);
        $this->ensureShopContextAccess($shop);

        $user = Auth::user();
        $selectedCategoryId = (int) request()->integer('category_id');
        $search = trim((string) request()->string('search'));
        $subcategories = $this->subCategoryRepository->forAdminList(
            $user,
            (int) $shop->id,
            $selectedCategoryId ?: null,
            $search !== '' ? $search : null
        );
        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('shop_id', $shop->id)->orderBy('sort_order')->get();
        $selectedShopId = (int) $shop->id;
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.subcategory.index', compact('subcategories', 'shops', 'categories', 'selectedShopId', 'selectedCategoryId', 'search', 'currentShop', 'isContextShop'));
    }

    public function create(): View
    {
        $this->authorize('create', SubCategory::class);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $categories = $this->categoryRepository->forAdminList(Auth::user());
        $currentShop = null;
        $isContextShop = false;

        return view('admin.subcategory.create', compact('shops', 'categories', 'currentShop', 'isContextShop'));
    }

    public function createForShop(Shop $shop): View
    {
        $this->authorize('create', SubCategory::class);
        $this->ensureShopContextAccess($shop);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('shop_id', $shop->id)->orderBy('sort_order')->get();
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.subcategory.create', compact('shops', 'categories', 'currentShop', 'isContextShop'));
    }

    public function store(StoreSubCategoryRequest $request): RedirectResponse
    {
        $this->subCategoryService->create($request->validated(), Auth::user());

        return redirect()->route('subcategory.index')->with('success', 'Subcategory created successfully.');
    }

    public function storeForShop(StoreSubCategoryRequest $request, Shop $shop): RedirectResponse
    {
        $this->ensureShopContextAccess($shop);

        $this->subCategoryService->create($request->validated(), Auth::user());

        return redirect()->route('admin.shop.subcategory.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Subcategory created successfully.');
    }

    public function edit(SubCategory $subcategory): View
    {
        $this->authorize('update', $subcategory);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $categories = $this->categoryRepository->forAdminList(Auth::user(), $subcategory->shop_id);
        $currentShop = null;
        $isContextShop = false;

        return view('admin.subcategory.edit', compact('subcategory', 'shops', 'categories', 'currentShop', 'isContextShop'));
    }

    public function editForShop(Shop $shop, SubCategory $subcategory): View
    {
        $this->authorize('update', $subcategory);
        $this->ensureShopContextAccess($shop);
        $this->ensureSubCategoryBelongsToShop($shop, $subcategory);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $categories = Category::query()->where('shop_id', $shop->id)->orderBy('sort_order')->get();
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.subcategory.edit', compact('subcategory', 'shops', 'categories', 'currentShop', 'isContextShop'));
    }

    public function update(UpdateSubCategoryRequest $request, SubCategory $subcategory): RedirectResponse
    {
        $this->subCategoryService->update($subcategory, $request->validated(), Auth::user());

        return redirect()->route('subcategory.index')->with('success', 'Subcategory updated successfully.');
    }

    public function updateForShop(UpdateSubCategoryRequest $request, Shop $shop, SubCategory $subcategory): RedirectResponse
    {
        $this->authorize('update', $subcategory);
        $this->ensureShopContextAccess($shop);
        $this->ensureSubCategoryBelongsToShop($shop, $subcategory);

        $this->subCategoryService->update($subcategory, $request->validated(), Auth::user());

        return redirect()->route('admin.shop.subcategory.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Subcategory updated successfully.');
    }

    public function destroy(SubCategory $subcategory): RedirectResponse
    {
        $this->authorize('delete', $subcategory);

        try {
            $this->subCategoryService->delete($subcategory);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->route('subcategory.index')->with('success', 'Subcategory deleted successfully.');
    }

    public function toggleStatus(SubCategory $subcategory): JsonResponse
    {
        $this->authorize('update', $subcategory);

        $subcategory = $this->subCategoryService->toggleStatus($subcategory, Auth::user());

        return response()->json([
            'message' => 'Subcategory status updated successfully.',
            'is_active' => (bool) $subcategory->is_active,
            'label' => $subcategory->is_active ? 'Active' : 'Inactive',
        ]);
    }

    public function destroyForShop(Shop $shop, SubCategory $subcategory): RedirectResponse
    {
        $this->authorize('delete', $subcategory);
        $this->ensureShopContextAccess($shop);
        $this->ensureSubCategoryBelongsToShop($shop, $subcategory);

        try {
            $this->subCategoryService->delete($subcategory);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.shop.subcategory.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Subcategory deleted successfully.');
    }

    public function toggleStatusForShop(Shop $shop, SubCategory $subcategory): JsonResponse
    {
        $this->authorize('update', $subcategory);
        $this->ensureShopContextAccess($shop);
        $this->ensureSubCategoryBelongsToShop($shop, $subcategory);

        $subcategory = $this->subCategoryService->toggleStatus($subcategory, Auth::user());

        return response()->json([
            'message' => 'Subcategory status updated successfully.',
            'is_active' => (bool) $subcategory->is_active,
            'label' => $subcategory->is_active ? 'Active' : 'Inactive',
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('create', SubCategory::class);

        $data = $request->validate([
            'subcategory_ids' => 'required|array|min:1',
            'subcategory_ids.*' => 'required|integer|exists:subcategories,id',
            'shop_id' => 'nullable|integer|exists:shops,id',
            'category_id' => 'nullable|integer|exists:categories,id',
        ]);

        $this->subCategoryService->reorder(
            $data['subcategory_ids'],
            Auth::user(),
            $data['shop_id'] ?? null,
            $data['category_id'] ?? null
        );

        return response()->json(['message' => 'Subcategory order updated successfully.']);
    }

    public function reorderForShop(Request $request, Shop $shop): JsonResponse
    {
        $this->authorize('create', SubCategory::class);
        $this->ensureShopContextAccess($shop);

        $data = $request->validate([
            'subcategory_ids' => 'required|array|min:1',
            'subcategory_ids.*' => 'required|integer|exists:subcategories,id',
            'category_id' => 'nullable|integer|exists:categories,id',
        ]);

        $this->subCategoryService->reorder(
            $data['subcategory_ids'],
            Auth::user(),
            (int) $shop->id,
            $data['category_id'] ?? null
        );

        return response()->json(['message' => 'Subcategory order updated successfully.']);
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

    private function ensureSubCategoryBelongsToShop(Shop $shop, SubCategory $subcategory): void
    {
        abort_if((int) $subcategory->shop_id !== (int) $shop->id, 404);
    }
}
