<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

class PaymentCannotBeVerified extends RuntimeException implements ShouldntReport
{
    public function __construct(string $status)
    {
        parent::__construct("A payment with status [{$status}] cannot be verified.");
    }
}
