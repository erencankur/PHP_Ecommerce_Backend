<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Persistence\Database;
use Throwable;

/**
 * Liveness/readiness endpoint used by Docker and Coolify healthchecks.
 */
final class HealthController
{
    public function __construct(private readonly Database $database)
    {
    }

    public function check(Request $request): Response
    {
        $dbOk = true;
        try {
            $this->database->connection()->query('SELECT 1');
        } catch (Throwable) {
            $dbOk = false;
        }

        return Response::success([
            'status' => $dbOk ? 'ok' : 'degraded',
            'database' => $dbOk ? 'up' : 'down',
            'time' => gmdate('c'),
        ], 'Servis çalışıyor.', $dbOk ? 200 : 503);
    }
}
