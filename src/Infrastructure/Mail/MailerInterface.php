<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

interface MailerInterface
{
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): void;
}
