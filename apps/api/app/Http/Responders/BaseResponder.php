<?php

namespace App\Http\Responders;

use App\Http\Enums\HttpResponseCode;
use Illuminate\Http\JsonResponse;

abstract class BaseResponder
{
    /**
     * 指定した HTTP status code で JSON response を生成する。
     * Resource の戻り値 shape は endpoint ごとに異なるため、shape の制約は呼び出し側 Responder の signature で表現する。
     *
     * @param  array{message: string, data: array<string, mixed>}  $responseData
     */
    protected function jsonResponse(HttpResponseCode $code, array $responseData): JsonResponse
    {
        return response()->json($responseData, $code->value);
    }
}
