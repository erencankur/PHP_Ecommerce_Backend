<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * PSR-15-inspired middleware contract. Each middleware may inspect/alter the
 * request, short-circuit with its own response, or delegate to the next
 * handler in the pipeline.
 */
interface MiddlewareInterface
{
    /**
     * @param callable(Request): Response $next
     */
    public function process(Request $request, callable $next): Response;
}
