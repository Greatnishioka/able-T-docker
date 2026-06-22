<?php

namespace App\Http\Actions;

use App\Http\Enums\HttpResponseCode;
use App\Http\Requests\HealthRequest;
use App\Http\Responders\HealthResponder;
use Illuminate\Http\JsonResponse;

final class HealthAction
{
    public function __construct(private readonly HealthResponder $responder) {}

    public function __invoke(HealthRequest $request): JsonResponse
    {
        return $this->responder->success(HttpResponseCode::OK, 'OK');
    }
}
