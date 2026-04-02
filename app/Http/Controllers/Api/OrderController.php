<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponserTrait;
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
        $idRule = config('api.encrypt_ids') ? 'required|string' : 'required|integer|exists:shops,id';
        $productIdRule = config('api.encrypt_ids') ? 'required|string' : 'required|integer|exists:products,id';
        $optionGroupIdRule = config('api.encrypt_ids') ? 'required_with:items.*.options|string' : 'required_with:items.*.options|integer|exists:product_option_groups,id';
        $nullableIdRule = config('api.encrypt_ids') ? 'nullable|string' : 'nullable|integer|exists:product_option_values,id';

        $validator = Validator::make($request->all(), [
            'shop_id' => $idRule,
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:50',
            'pickup_info' => 'nullable|string',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => $productIdRule,
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.options' => 'nullable|array',
            'items.*.options.*.option_group_id' => $optionGroupIdRule,
            'items.*.options.*.option_value_id' => $nullableIdRule,
            'items.*.options.*.text_value' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Request failed', $validator->errors()->toArray(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $order = $this->orderService->createOrder($validator->validated());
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
