<?php

namespace App\Domain\Market\Exceptions;

use RuntimeException;

final class InsufficientStockException extends RuntimeException{
    public function __construct(){
        parent::__construct('Недостаточно ресурса на складе');
    }
}