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
    private const TEMPLATE_LOCALE = 'nl';

    public function index(Shop $shop): View
    {
        $this->ensureShopAccess($shop);

        $templates = ShopMailTemplate::query()
            ->where('shop_id', $shop->id)
            ->orderByDesc('id')
            ->get();

        $templates->each(function (ShopMailTemplate $template): void {
            $template->subject = $this->getTemplateFieldForLocale($template, 'subject');
        });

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

        $template = new ShopMailTemplate();
        $template->shop_id = $shop->id;
        $template->name = $data['name'];
        $template->type = strtolower(trim($data['type']));
        $template->is_active = (bool) ($data['is_active'] ?? true);

        $this->setTemplateFieldForLocale($template, 'subject', (string) ($data['subject'] ?? ''));
        $this->setTemplateFieldForLocale($template, 'content', '<mjml><mj-body><mj-section><mj-column><mj-text>Begin hier</mj-text></mj-column></mj-section></mj-body></mjml>');
        $this->setTemplateFieldForLocale($template, 'html_content', '<!doctype html><html lang="nl"><body><p>Begin hier</p></body></html>');
        $this->setTemplateFieldForLocale($template, 'gp_data', '{}');

        $template->save();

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

        $template->name = $data['name'];
        $template->type = strtolower(trim($data['type']));
        $template->is_active = (bool) ($data['is_active'] ?? false);
        $this->setTemplateFieldForLocale($template, 'subject', (string) ($data['subject'] ?? ''));
        $template->save();

        return redirect()
            ->route('admin.mail-template.index', AdminShopRouteId::encode($shop, Auth::user()))
            ->with('success', 'Mail template updated successfully.');
    }

    public function edit(Shop $shop, ShopMailTemplate $template): View
    {
        $this->ensureShopAccess($shop);
        $this->ensureTemplateBelongsToShop($shop, $template);

        $shopRouteValue = AdminShopRouteId::encode($shop, Auth::user());
        $projectData = $this->getTemplateFieldForLocale($template, 'gp_data', '{}');
        $template->content = $this->getTemplateFieldForLocale($template, 'content');
        $template->html_content = $this->getTemplateFieldForLocale($template, 'html_content');
        $template->subject = $this->getTemplateFieldForLocale($template, 'subject');
        $template->gp_data = $projectData;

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

        $existingGpData = $this->getTemplateFieldForLocale($template, 'gp_data', '{}');
        $existingContent = $this->getTemplateFieldForLocale($template, 'content');
        $existingHtml = $this->getTemplateFieldForLocale($template, 'html_content');

        $this->setTemplateFieldForLocale($template, 'gp_data', (string) ($data['gp_data'] ?? $existingGpData));
        $this->setTemplateFieldForLocale($template, 'content', (string) ($data['content'] ?? $existingContent));
        $this->setTemplateFieldForLocale($template, 'html_content', (string) ($data['html_content'] ?? $existingHtml));
        $template->save();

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

        $decoded = json_decode($this->getTemplateFieldForLocale($template, 'gp_data', '{}'), true);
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

        $content = $this->getTemplateFieldForLocale($template, 'html_content', '<html><body><p>No HTML content found.</p></body></html>');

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

    private function setTemplateFieldForLocale(ShopMailTemplate $template, string $field, string $value): void
    {
        $template->setTranslation($field, self::TEMPLATE_LOCALE, $value);
    }

    private function getTemplateFieldForLocale(ShopMailTemplate $template, string $field, string $fallback = ''): string
    {
        $translated = (string) $template->getTranslation($field, self::TEMPLATE_LOCALE, false);
        if (trim($translated) !== '') {
            return $translated;
        }

        $rawValue = $template->getRawOriginal($field);
        if (is_string($rawValue) && $rawValue !== '') {
            $decoded = json_decode($rawValue, true);
            if (is_array($decoded) && isset($decoded[self::TEMPLATE_LOCALE]) && is_string($decoded[self::TEMPLATE_LOCALE])) {
                return $decoded[self::TEMPLATE_LOCALE];
            }

            return $rawValue;
        }

        return $fallback;
    }
}
