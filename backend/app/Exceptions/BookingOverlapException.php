<?php

namespace App\Exceptions;

use RuntimeException;

class BookingOverlapException extends RuntimeException
{
    public function __construct(string $message = 'The selected time slot overlaps with an existing confirmed booking.')
    {
        parent::__construct($message);
    }
}
