<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

/**
 * No-op mailer for testing and local development where SMTP is unavailable.
 * Captures the last message so tests can assert on it.
 */
final class NullMailer implements MailerInterface
{
    /** @var array{to: string, name: string, subject: string, body: string}|null */
    public ?array $lastMessage = null;

    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): void
    {
        $this->lastMessage = [
            'to' => $toEmail,
            'name' => $toName,
            'subject' => $subject,
            'body' => $htmlBody,
        ];
    }
}
