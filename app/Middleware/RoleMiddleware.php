<?php
declare(strict_types=1);

namespace App\Middleware;

final class RoleMiddleware
{
    public function __construct(private string|array $roles)
    {
    }

    public function handle(callable $next): void
    {
        requireRole($this->roles);
        $next();
    }
}
