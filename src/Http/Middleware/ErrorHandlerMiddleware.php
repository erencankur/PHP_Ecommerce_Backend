<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Exception\DomainException;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Config\Config;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Outermost middleware. Converts any thrown exception into a safe JSON
 * envelope. Domain exceptions expose their status/message/errors; anything
 * else becomes a generic 500 with details hidden unless APP_DEBUG is on.
 */
final class ErrorHandlerMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        try {
            return $next($request);
        } catch (DomainException $e) {
            return Response::error($e->getMessage(), $e->statusCode(), $e->errors());
        } catch (Throwable $e) {
            $this->logger->error('Unhandled exception', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'path' => $request->path,
            ]);

            $message = $this->config->isDebug()
                ? $e->getMessage()
                : 'Sunucu hatası oluştu. Lütfen daha sonra tekrar deneyin.';

            return Response::error($message, 500);
        }
    }
}
