<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
use App\Models\Shop;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderController extends Controller
{
    use ApiResponserTrait;
    private OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function indexAction(Request $request)
    {
        $productIdRule = config('api.encrypt_ids') ? 'required|string' : 'required|integer|exists:products,id';
        $optionGroupIdRule = config('api.encrypt_ids') ? 'required_with:items.*.options|string' : 'required_with:items.*.options|integer|exists:product_option_groups,id';
        $nullableIdRule = config('api.encrypt_ids') ? 'nullable|string' : 'nullable|integer|exists:product_option_values,id';

        $validator = Validator::make($request->all(), [
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:50',
            'pickup_date' => 'nullable|string',
            'pickup_time' => 'nullable|string',
            'notes' => 'nullable|string',
            'remark' => 'nullable|string',
            'payment_mode' => 'nullable|in:normal,stripe',
            'success_url' => 'nullable|url|max:1000',
            'cancel_url' => 'nullable|url|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => $productIdRule,
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.options' => 'nullable|array',
            'items.*.options.*.option_group_id' => $optionGroupIdRule,
            'items.*.options.*.option_value_id' => $nullableIdRule,
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /** @var Shop $shop */
            $shop = $request->attributes->get('shop');
            $order = $this->orderService->createOrder($shop, $validator->validated());
        } catch (NotFoundHttpException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_NOT_FOUND);
        } catch (RuntimeException $exception) {
            return $this->errorResponse($exception->getMessage(), null, Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            return $this->errorResponse('Unable to create order.', ['server' => [$exception->getMessage()]], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return $this->successResponse($order, Response::HTTP_CREATED, 'Order created successfully.');
    }
}
