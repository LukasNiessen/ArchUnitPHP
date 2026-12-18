<?php

declare(strict_types=1);

namespace App\Api;

use App\Infrastructure\Storage;

final class Handler
{
    public function store(Storage $storage): Storage
    {
        require __DIR__ . '/../Infrastructure/boot.php';

        return new Storage();
    }
}
