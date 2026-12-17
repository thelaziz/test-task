<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class UnreadableImageException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The uploaded image is corrupted or cannot be processed.');
    }
}
