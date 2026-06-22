<?php

namespace App\Http\Enums;

enum HttpResponseCode: int
{
    case OK = 200;
    case CREATED = 201; // 基本的には Ok で行きたいので、この case は死に実装かも
    case ACCEPTED = 202;
    case NO_CONTENT = 204;
    case BAD_REQUEST = 400;
    case UNAUTHORIZED = 401;
    case FORBIDDEN = 403;
    case NOT_FOUND = 404;
    case UNPROCESSABLE_ENTITY = 422;
    case INTERNAL_SERVER_ERROR = 500;

    public function getValue(): int
    {
        return $this->value;
    }
}
