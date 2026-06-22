<?php

namespace App\Http\Responders\Sample;

use Illuminate\Http\JsonResponse;

/**
 * Responder が App\Http\Responders\BaseResponder を継承していない違反 fixture。
 * ResponderMustExtendBaseResponderRule の検証対象として使用される。
 */
final class SampleResponder
{
    public function success(): JsonResponse
    {
        return new JsonResponse([]);
    }
}
