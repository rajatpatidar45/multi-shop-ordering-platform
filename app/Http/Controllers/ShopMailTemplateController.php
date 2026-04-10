<?php

namespace App\Http\Controllers;

use App\AdminShopRouteId;
use App\Models\Shop;
use App\Models\ShopMailTemplate;
use App\Utils\Constants;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ShopMailTemplateController extends Controller
{
    public function index(Shop $shop): View
    {
        $this->ensureShopAccess($shop);

        $templates = ShopMailTemplate::query()
            ->where('shop_id', $shop->id)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $shopRouteValue = AdminShopRouteId::encode($shop, Auth::user());

        return view('admin.mail-template.index', compact('shop', 'templates', 'shopRouteValue'));
    }

    public function store(Request $request, Shop $shop): RedirectResponse
    {
        $this->ensureShopAccess($shop);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        ShopMailTemplate::query()->create([
            'shop_id' => $shop->id,
            'name' => $data['name'],
            'type' => strtolower(trim($data['type'])),
            'subject' => $data['subject'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'content' => '<mjml><mj-body><mj-section><mj-column><mj-text>Start here</mj-text></mj-column></mj-section></mj-body></mjml>',
            'html_content' => '<!doctype html><html><body><p>Start here</p></body></html>',
            'gp_data' => '{}',
        ]);

        return redirect()
            ->route('admin.mail-template.index', AdminShopRouteId::encode($shop, Auth::user()))
            ->with('success', 'Mail template created successfully.');
    }

    public function update(Request $request, Shop $shop, ShopMailTemplate $template): RedirectResponse
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:100'],
            'subject' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template->update([
            'name' => $data['name'],
            'type' => strtolower(trim($data['type'])),
            'subject' => $data['subject'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        return redirect()
            ->route('admin.mail-template.index', AdminShopRouteId::encode($shop, Auth::user()))
            ->with('success', 'Mail template updated successfully.');
    }

    public function edit(Shop $shop, ShopMailTemplate $template): View
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $shopRouteValue = AdminShopRouteId::encode($shop, Auth::user());
        $projectData = $template->gp_data ?: '{}';

        return view('admin.mail-template.builder', compact('shop', 'template', 'shopRouteValue', 'projectData'));
    }

    public function updateBuilder(Request $request, Shop $shop, ShopMailTemplate $template): RedirectResponse|JsonResponse
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $data = $request->validate([
            'gp_data' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'html_content' => ['nullable', 'string'],
        ]);

        $template->update([
            'gp_data' => $data['gp_data'] ?? '{}',
            'content' => $data['content'] ?? $template->content,
            'html_content' => $data['html_content'] ?? $template->html_content,
        ]);

        if ($request->expectsJson() || $request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => true,
                'message' => 'Template builder content saved successfully.',
            ]);
        }

        return redirect()
            ->route('admin.mail-template.edit', [AdminShopRouteId::encode($shop, Auth::user()), $template])
            ->with('success', 'Template builder content saved successfully.');
    }

    public function gpData(Shop $shop, ShopMailTemplate $template): JsonResponse
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $decoded = json_decode((string) ($template->gp_data ?: '{}'), true);
        if (! is_array($decoded)) {
            $decoded = [];
        }

        return response()->json($decoded);
    }

    public function uploadImages(Request $request, Shop $shop, ShopMailTemplate $template): JsonResponse
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $validated = $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,svg,webp', 'max:5120'],
        ]);

        $uploadedImages = [];
        $baseDirectory = 'mail-template-images/' . $shop->id . '/' . $template->id;

        foreach ($validated['images'] as $image) {
            $path = $image->store($baseDirectory, 'public');
            $uploadedImages[] = asset('storage/' . $path);
        }

        return response()->json([
            'status' => true,
            'message' => 'Images uploaded successfully.',
            'images' => $uploadedImages,
        ]);
    }

    public function images(Shop $shop, ShopMailTemplate $template): JsonResponse
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $baseDirectory = 'mail-template-images/' . $shop->id . '/' . $template->id;
        $disk = Storage::disk('public');

        if (! $disk->exists($baseDirectory)) {
            return response()->json([
                'status' => true,
                'images' => [],
            ]);
        }

        $images = collect($disk->files($baseDirectory))
            ->map(fn (string $path): string => asset('storage/' . $path))
            ->values()
            ->all();

        return response()->json([
            'status' => true,
            'images' => $images,
        ]);
    }

    public function preview(Shop $shop, ShopMailTemplate $template): View
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $content = $template->html_content ?: '<html><body><p>No HTML content found.</p></body></html>';

        return view('admin.mail-template.preview', compact('shop', 'template', 'content'));
    }

    public function destroy(Shop $shop, ShopMailTemplate $template): RedirectResponse
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $template->delete();

        return redirect()
            ->route('admin.mail-template.index', AdminShopRouteId::encode($shop, Auth::user()))
            ->with('success', 'Mail template deleted successfully.');
    }

    private function ensureShopAccess(Shop $shop): void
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

    private function ensureTemplateBelongsToShop(Shop $shop, ShopMailTemplate $template): void
    {
        abort_unless((int) $template->shop_id === (int) $shop->id, 404, 'Template not found for this shop.');
    }
}
