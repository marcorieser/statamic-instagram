<?php

declare(strict_types=1);

namespace MarcoRieser\StatamicInstagram\Graph;

use Illuminate\Http\Client\Response;
use RuntimeException;

final class RequestFailed extends RuntimeException
{
    /**
     * Meta's error payload, if the response had one.
     */
    public static function fromResponse(string $message, Response $response): self
    {
        $error = $response->json('error');

        return new self($error ? $message.' '.json_encode($error) : $message);
    }
}
