<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Interfaces\CategoryRepositoryInterface;
use App\Models\Category;
use App\Models\Shop;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Utils\Constants;
use RuntimeException;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly CategoryService $categoryService
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Category::class);

        $user = Auth::user();
        $selectedShopId = (int) $request->integer('shop_id');
        $categories = $this->categoryRepository->forAdminList($user, $selectedShopId ?: null);
        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $currentShop = null;
        $isContextShop = false;

        return view('admin.category.index', compact('categories', 'shops', 'selectedShopId', 'currentShop', 'isContextShop'));
    }

    public function indexByShop(Shop $shop): View
    {
        $this->authorize('viewAny', Category::class);
        $this->ensureShopContextAccess($shop);

        $user = Auth::user();
        $categories = $this->categoryRepository->forAdminList($user, (int) $shop->id);
        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $selectedShopId = (int) $shop->id;
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.category.index', compact('categories', 'shops', 'selectedShopId', 'currentShop', 'isContextShop'));
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $currentShop = null;
        $isContextShop = false;

        return view('admin.category.create', compact('shops', 'currentShop', 'isContextShop'));
    }

    public function createForShop(Shop $shop): View
    {
        $this->authorize('create', Category::class);
        $this->ensureShopContextAccess($shop);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.category.create', compact('shops', 'currentShop', 'isContextShop'));
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categoryService->create($request->validated(), Auth::user());

        return redirect()->route('category.index')->with('success', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $currentShop = null;
        $isContextShop = false;

        return view('admin.category.edit', compact('category', 'shops', 'currentShop', 'isContextShop'));
    }

    public function editForShop(Shop $shop, Category $category): View
    {
        $this->authorize('update', $category);
        $this->ensureShopContextAccess($shop);
        $this->ensureCategoryBelongsToShop($shop, $category);

        $shops = Shop::query()->where('is_active', true)->orderBy('name')->get();
        $currentShop = $shop;
        $isContextShop = true;

        return view('admin.category.edit', compact('category', 'shops', 'currentShop', 'isContextShop'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categoryService->update($category, $request->validated(), Auth::user());

        return redirect()->route('category.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        try {
            $this->categoryService->delete($category);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->route('category.index')->with('success', 'Category deleted successfully.');
    }

    public function toggleStatus(Category $category): JsonResponse
    {
        $this->authorize('update', $category);

        $category = $this->categoryService->toggleStatus($category, Auth::user());

        return response()->json([
            'message' => 'Category status updated successfully.',
            'is_active' => (bool) $category->is_active,
            'label' => $category->is_active ? 'Active' : 'Inactive',
        ]);
    }

    public function storeForShop(StoreCategoryRequest $request, Shop $shop): RedirectResponse
    {
        $this->ensureShopContextAccess($shop);

        $this->categoryService->create($request->validated(), Auth::user());

        return redirect()->route('admin.shop.category.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Category created successfully.');
    }

    public function updateForShop(UpdateCategoryRequest $request, Shop $shop, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $this->ensureShopContextAccess($shop);
        $this->ensureCategoryBelongsToShop($shop, $category);

        $this->categoryService->update($category, $request->validated(), Auth::user());

        return redirect()->route('admin.shop.category.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Category updated successfully.');
    }

    public function destroyForShop(Shop $shop, Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);
        $this->ensureShopContextAccess($shop);
        $this->ensureCategoryBelongsToShop($shop, $category);

        try {
            $this->categoryService->delete($category);
        } catch (RuntimeException $exception) {
            return redirect()->back()->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.shop.category.index', AdminShopRouteId::encode($shop, Auth::user()))->with('success', 'Category deleted successfully.');
    }

    public function toggleStatusForShop(Shop $shop, Category $category): JsonResponse
    {
        $this->authorize('update', $category);
        $this->ensureShopContextAccess($shop);
        $this->ensureCategoryBelongsToShop($shop, $category);

        $category = $this->categoryService->toggleStatus($category, Auth::user());

        return response()->json([
            'message' => 'Category status updated successfully.',
            'is_active' => (bool) $category->is_active,
            'label' => $category->is_active ? 'Active' : 'Inactive',
        ]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $this->authorize('create', Category::class);

        $data = $request->validate([
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'required|integer|exists:categories,id',
            'shop_id' => 'nullable|integer|exists:shops,id',
        ]);

        $this->categoryService->reorder(
            $data['category_ids'],
            Auth::user(),
            $data['shop_id'] ?? null
        );

        return response()->json(['message' => 'Category order updated successfully.']);
    }

    public function reorderForShop(Request $request, Shop $shop): JsonResponse
    {
        $this->authorize('create', Category::class);
        $this->ensureShopContextAccess($shop);

        $data = $request->validate([
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'required|integer|exists:categories,id',
        ]);

        $this->categoryService->reorder(
            $data['category_ids'],
            Auth::user(),
            (int) $shop->id
        );

        return response()->json(['message' => 'Category order updated successfully.']);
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

    private function ensureCategoryBelongsToShop(Shop $shop, Category $category): void
    {
        abort_if((int) $category->shop_id !== (int) $shop->id, 404);
    }
}
