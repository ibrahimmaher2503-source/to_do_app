<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class ConflictException extends HttpException
{
    public function __construct(
        string $message = 'Conflict',
        public readonly ?array $currentState = null,
    ) {
        parent::__construct(409, $message);
    }
}
