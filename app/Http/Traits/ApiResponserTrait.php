<?php
namespace App\Http\Traits;

use Illuminate\Http\Response;

trait ApiResponserTrait{

    public function successResponse($data, int $httpResponseCode = 200,string $message)
    {
        return response()->json([
            'success'    => true,
            'message'    => $message ?? null,
            'data'       => $data ?? null,
            'errors'     => null,
        ], $httpResponseCode);
    }

public function errorResponse(string $message,?array $errors = [], int $httpResponseCode = 400 ,$data = null) {
        return response()->json([
            'success'    => false,
            'message'    => $message ?? null,
            'data'       => $data ?? null,
            'errors'     => $errors ?? null,
        ], $httpResponseCode);
    }
}
