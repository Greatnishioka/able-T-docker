<?php

namespace App\Http\Responders\Sample;

use App\Http\Enums\HttpResponseCode;
use App\Http\Responders\BaseResponder;
use Illuminate\Http\JsonResponse;

/**
 * Responder が App\Http\Responders\BaseResponder を継承している合致 fixture。
 * ResponderMustExtendBaseResponderRule が誤検知しないことを確認するために使用される。
 */
final class CompliantResponder extends BaseResponder
{
    public function success(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }

    public function error(HttpResponseCode $code, string $message): JsonResponse
    {
        return $this->jsonResponse($code, ['message' => $message, 'data' => []]);
    }
}
