<?php

namespace App\Domain\Production\Exceptions;

use RuntimeException;

final class InsufficientCoinsException extends RuntimeException{
    public function __construct()
    {
        parent::__construct('Недостаточно монет.');
    }
}