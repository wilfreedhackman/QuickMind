<?php

namespace App\Services\Sandbox;

use RuntimeException;

final class MultipleStatementsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Une seule requête à la fois.');
    }
}
