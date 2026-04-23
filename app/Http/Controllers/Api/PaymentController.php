<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Models\AppSetting;
use App\Models\Shop;
use App\Services\OrderService;
use App\Services\ValidationMessageService;
use App\Utils\AppSettingKeys;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PaymentController extends Controller
{
    use ApiResponserTrait;

    public function __construct(
        private readonly OrderService $orderService,
        private readonly ValidationMessageService $validationMessageService
    ) {
    }

    public function create(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'checkout_session_id' => 'required|string|max:255',
                'success_url' => 'nullable|url|max:1000',
                'cancel_url' => 'nullable|url|max:1000',
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $data = $this->orderService->createCheckoutSessionForExistingOrder(
                $shop,
                (string) $validator->validated()['checkout_session_id'],
                $validator->validated()
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            Log::error('Failed to create Stripe checkout session.', [
                'shop_id' => $shop->id ?? null,
                'checkout_session_id' => $validator->validated()['checkout_session_id'] ?? null,
                'message' => $exception->getMessage(),
            ]);
            return $this->errorResponse('Unable to create Stripe checkout session.', null, Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($data, Response::HTTP_OK, 'Stripe checkout session created successfully.');
    }

    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signatureHeader = (string) $request->header('Stripe-Signature', '');
        $secrets = $this->stripeWebhookSecrets();

        if (count($secrets) === 0) {
            Log::warning('Stripe webhook secret is not configured.');
            return response()->json(['message' => 'Webhook secret not configured.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (! $this->isStripeWebhookSignatureValid($payload, $signatureHeader, $secrets)) {
            return response()->json(['message' => 'Invalid Stripe webhook signature.'], Response::HTTP_BAD_REQUEST);
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            return response()->json(['message' => 'Invalid Stripe webhook payload.'], Response::HTTP_BAD_REQUEST);
        }

        $eventType = (string) data_get($event, 'type', '');
        $object = data_get($event, 'data.object');

        try {
            if (is_array($object) && in_array($eventType, ['checkout.session.completed', 'checkout.session.expired'], true)) {
                $this->orderService->syncStripeCheckoutSessionFromWebhook($object);
            }
        } catch (\Throwable $exception) {
            Log::error('Stripe webhook processing failed.', [
                'event_type' => $eventType,
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'Webhook processing failed.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json(['received' => true], Response::HTTP_OK);
    }

    private function stripeWebhookSecrets(): array
    {
        $secrets = [];

        $envSecret = trim((string) config('services.stripe.webhook_secret', ''));
        if ($envSecret !== '') {
            $secrets[] = $envSecret;
        }

        $appSecrets = AppSetting::query()
            ->where('key', AppSettingKeys::SHOP_STRIPE_WEBHOOK_SECRET)
            ->whereNotNull('value')
            ->pluck('value')
            ->all();

        foreach ($appSecrets as $value) {
            $secret = trim((string) $value);
            if ($secret === '') {
                continue;
            }
            if (! in_array($secret, $secrets, true)) {
                $secrets[] = $secret;
            }
        }

        return $secrets;
    }

    private function isStripeWebhookSignatureValid(string $payload, string $signatureHeader, array $secrets): bool
    {
        foreach ($secrets as $secret) {
            try {
                Webhook::constructEvent($payload, $signatureHeader, $secret);
                return true;
            } catch (SignatureVerificationException|\UnexpectedValueException $exception) {
                continue;
            }
        }

        return false;
    }

    public function verify(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'order_number' => 'required|string|max:255',
                'checkout_session_id' => 'required|string|max:255',
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $validated = $validator->validated();
            $checkoutSessionId = trim((string) $validated['checkout_session_id']);
            $orderNumber = trim((string) $validated['order_number']);
            $data = $this->orderService->verifyStripeCheckoutSessionByOrderNumber(
                $shop,
                $orderNumber,
                $checkoutSessionId
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            Log::error('Error verifying Stripe checkout session: ' . $exception->getMessage(), [
                'exception' => $exception,
                'shop_id' => $request->attributes->get('shop')->id ?? null,
                'checkout_session_id' => $validator->validated()['checkout_session_id'] ?? null,
                'order_number' => $validator->validated()['order_number'] ?? null,
            ]);
            return $this->errorResponse('Unable to verify Stripe checkout session.', null, Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $responsePayload = [
            'order_number' => (string) ($data['order_number'] ?? $orderNumber),
            'payment_status' => (string) ($data['payment_status'] ?? 'unpaid'),
            'is_paid' => (bool) ($data['is_paid'] ?? false),
            'paid_at' => $data['paid_at'] ?? null,
        ];

        return $this->successResponse($responsePayload, Response::HTTP_OK, 'Stripe checkout session verified successfully.');
    }

    public function cancel(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'checkout_session_id' => 'required|string|max:255',
            ],
            $this->validationMessageService->getFieldRuleMessages()
        );

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $data = $this->orderService->markStripeOrderCancelled(
                $shop,
                (string) $validator->validated()['checkout_session_id']
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            return $this->errorResponse('Unable to mark Stripe checkout as cancelled.', ['server' => [$exception->getMessage()]], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($data, Response::HTTP_OK, 'Stripe checkout cancellation request processed.');
    }
}
