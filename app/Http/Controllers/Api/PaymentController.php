<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Models\Shop;
use App\Services\OrderService;
use App\Services\ValidationMessageService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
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
                'order_number' => 'required|string|max:255',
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
                (string) $validator->validated()['order_number'],
                $validator->validated()
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            return $this->errorResponse('Unable to create Stripe checkout session.', ['server' => [$exception->getMessage()]], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($data, Response::HTTP_OK, 'Stripe checkout session created successfully.');
    }

    public function verify(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'checkout_session_id' => 'nullable|required_without:order_number|string|max:255',
                'order_number' => 'nullable|required_without:checkout_session_id|string|max:255',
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
            $checkoutSessionId = trim((string) ($validated['checkout_session_id'] ?? ''));
            $orderNumber = trim((string) ($validated['order_number'] ?? ''));

            if ($checkoutSessionId !== '') {
                $data = $this->orderService->verifyStripeCheckoutSession($shop, $checkoutSessionId);
            } else {
                $data = $this->orderService->verifyStripeCheckoutSessionByOrderNumber($shop, $orderNumber);
            }
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            return $this->errorResponse('Unable to verify Stripe checkout session.', ['server' => [$exception->getMessage()]], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($data, Response::HTTP_OK, 'Stripe checkout session verified successfully.');
    }

    public function cancel(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'order_number' => 'required|string|max:255',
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
                (string) $validator->validated()['order_number']
            );
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            return $this->errorResponse('Unable to mark Stripe checkout as cancelled.', ['server' => [$exception->getMessage()]], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($data, Response::HTTP_OK, 'Stripe checkout marked as cancelled.');
    }
}
