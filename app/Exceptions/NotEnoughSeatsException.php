<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class NotEnoughSeatsException extends ConflictHttpException // = erreur 409
{
    public function __construct(public readonly int $remaining)
    {
        parent::__construct('Il ne reste pas assez de places.');
    }
}
