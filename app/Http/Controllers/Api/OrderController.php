<?php

namespace App\Http\Controllers\Api;

use App\ApiId;
use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Models\Product;
use App\Models\Shop;
use App\Services\OrderService;
use App\Services\TurnstileService;
use App\Services\ValidationMessageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderController extends Controller
{
    use ApiResponserTrait;

    private const HONEYPOT_MIN_FILL_TIME_SECONDS = 1;
    private const HONEYPOT_MAX_FORM_AGE_SECONDS = 7200;

    private OrderService $orderService;
    private TurnstileService $turnstileService;
    private ValidationMessageService $validationMessageService;

    public function __construct(
        OrderService $orderService,
        ValidationMessageService $validationMessageService,
        TurnstileService $turnstileService
    )
    {
        $this->orderService = $orderService;
        $this->validationMessageService = $validationMessageService;
        $this->turnstileService = $turnstileService;
    }

    public function indexAction(Request $request)
    {
        /** @var Shop|null $shop */
        $shop = $request->attributes->get('shop');
        $orderComposition = $this->determineOrderComposition($shop, $request->input('items', []));
        $requiresPickupFields = $orderComposition['has_sale_items'];
        $requiresRentFields = $orderComposition['has_rent_items'];

        $productIdRule = config('api.encrypt_ids') ? 'required|string' : 'required|integer|exists:products,id';
        $optionGroupIdRule = config('api.encrypt_ids') ? 'required_with:items.*.options|string' : 'required_with:items.*.options|integer|exists:product_option_groups,id';
        $nullableIdRule = config('api.encrypt_ids') ? 'nullable|string' : 'nullable|integer|exists:product_option_values,id';
        $turnstileTokenRule = $this->turnstileService->isEnabled() ? 'required|string' : 'nullable|string';
        $pickupDateRule = $requiresPickupFields ? 'required|string' : 'nullable|string';
        $pickupTimeRule = $requiresPickupFields ? 'required|string' : 'nullable|string';
        $rentStartDateRule = $requiresRentFields ? 'required|date' : 'nullable|date';
        $rentEndDateRule = $requiresRentFields
            ? 'required|date|after_or_equal:rent_start_date'
            : 'nullable|date|after_or_equal:rent_start_date';

        $validator = Validator::make(
            $request->all(),
            [
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'required|email:rfc,dns|max:255|',
                'customer_phone' => 'required|string|max:50',
                'pickup_date' => $pickupDateRule,
                'pickup_time' => $pickupTimeRule,
                'rent_start_date' => $rentStartDateRule,
                'rent_end_date' => $rentEndDateRule,
                'notes' => 'nullable|string',
                'remark' => 'nullable|string',
                'hp_field' => 'nullable|string|max:255',
                'hp_started_at' => 'required|integer|min:1',
                'turnstile_token' => $turnstileTokenRule,
                'payment_mode' => 'nullable|in:normal,stripe',
                'success_url' => 'nullable|url|max:1000',
                'items' => 'required|array|min:1',
                'items.*.product_id' => $productIdRule,
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.options' => 'nullable|array',
                'items.*.options.*.option_group_id' => $optionGroupIdRule,
                'items.*.options.*.option_value_id' => $nullableIdRule,
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();
        if (! $this->passesHoneypot($validated)) {
            $honeypotMessage = $this->validationMessageService->getFieldRuleMessage('form.honeypot')
                ?: 'Spam protection validation failed. Please reload the page and try again.';

            return $this->errorResponse('Request failed', [
                'form' => [$honeypotMessage],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (
            $this->turnstileService->isEnabled()
            && ! $this->turnstileService->verify((string) ($validated['turnstile_token'] ?? ''), $request->ip())
        ) {
            $turnstileMessage = $this->validationMessageService->getFieldRuleMessage('turnstile_token.turnstile')
                ?: 'Turnstile verification failed. Please try again.';

            return $this->errorResponse('Request failed', [
                'turnstile_token' => [$turnstileMessage],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        unset($validated['hp_field'], $validated['hp_started_at'], $validated['turnstile_token']);

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $order = $this->orderService->createOrder($shop, $validated);
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            Log::error('Error creating order: ' . $exception->getMessage(), [
                'exception' => $exception,
                'shop_id' => $request->attributes->get('shop')->id ?? null,
               'payload_summary' => [
                    'item_count' => is_array($validated['items'] ?? null) ? count($validated['items']) : 0,
                    'payment_mode' => $validated['payment_mode'] ?? null,
                    'has_pickup_date' => !empty($validated['pickup_date']),
                    'has_pickup_time' => !empty($validated['pickup_time']),
                    'has_rent_start_date' => !empty($validated['rent_start_date']),
                    'has_rent_end_date' => !empty($validated['rent_end_date']),
                    'email_domain' => $validated['customer_email'] ?? null,
                ],
            ]);
            return $this->errorResponse('Unable to create order. Please try again later.', null, Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($order, Response::HTTP_CREATED, 'Order created successfully.');
    }

    /**
     * @param array<int, mixed> $items
     * @return array{has_sale_items: bool, has_rent_items: bool}
     */
    private function determineOrderComposition(?Shop $shop, mixed $items): array
    {
        if (! $shop instanceof Shop || ! is_array($items) || count($items) === 0) {
            return [
                'has_sale_items' => true,
                'has_rent_items' => false,
            ];
        }

        $decodedIds = [];
        $expectsEncryptedIds = (bool) config('api.encrypt_ids');
        foreach ($items as $item) {
            $rawProductId = is_array($item) ? ($item['product_id'] ?? null) : null;
            if ($rawProductId === null || $rawProductId === '') {
                continue;
            }

            if (! $expectsEncryptedIds) {
                $numericId = (int) $rawProductId;
                if ($numericId > 0) {
                    $decodedIds[] = $numericId;
                }
                continue;
            }

            try {
                $decodedId = ApiId::decode($rawProductId, 'Invalid product id.');
                if ($decodedId > 0) {
                    $decodedIds[] = $decodedId;
                }
            } catch (\Throwable) {
                // Ignore decode errors here; primary validation/order service handles it.
            }
        }

        if (count($decodedIds) === 0) {
            return [
                'has_sale_items' => true,
                'has_rent_items' => false,
            ];
        }

        $decodedIds = array_values(array_unique($decodedIds));
        $typesByProductId = Product::query()
            ->where('shop_id', $shop->id)
            ->whereIn('id', $decodedIds)
            ->pluck('product_type', 'id');

        $hasRentItems = false;
        $hasSaleItems = false;

        foreach ($decodedIds as $decodedId) {
            $type = strtolower(trim((string) ($typesByProductId[$decodedId] ?? Product::TYPE_SALE)));
            if ($type === Product::TYPE_RENT) {
                $hasRentItems = true;
            } else {
                $hasSaleItems = true;
            }
        }

        return [
            'has_sale_items' => $hasSaleItems,
            'has_rent_items' => $hasRentItems,
        ];
    }

    private function passesHoneypot(array $payload): bool
    {
        $trapValue = trim((string) ($payload['hp_field'] ?? ''));
        if ($trapValue !== '') {
            return false;
        }

        $startedAt = (int) ($payload['hp_started_at'] ?? 0);
        if ($startedAt <= 0) {
            return false;
        }

        $startedAtSeconds = intdiv($startedAt, 1000);
        $nowSeconds = time();
        $ageInSeconds = $nowSeconds - $startedAtSeconds;

        if ($ageInSeconds < self::HONEYPOT_MIN_FILL_TIME_SECONDS) {
            return false;
        }

        if ($ageInSeconds > self::HONEYPOT_MAX_FORM_AGE_SECONDS) {
            return false;
        }

        return true;
    }
}
