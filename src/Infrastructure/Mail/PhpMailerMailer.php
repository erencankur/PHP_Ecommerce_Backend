<?php

declare(strict_types=1);

namespace App\Infrastructure\Mail;

use App\Infrastructure\Config\Config;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use Psr\Log\LoggerInterface;

/**
 * SMTP mailer backed by PHPMailer. Used for email verification and password
 * reset messages. Failures are logged but do not crash the request — the
 * caller decides whether delivery is critical.
 */
final class PhpMailerMailer implements MailerInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): void
    {
        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = $this->config->string('MAIL_HOST');
            $mailer->Port = $this->config->int('MAIL_PORT', 587);
            $mailer->CharSet = 'UTF-8';

            $username = $this->config->string('MAIL_USERNAME');
            if ($username !== '') {
                $mailer->SMTPAuth = true;
                $mailer->Username = $username;
                $mailer->Password = $this->config->string('MAIL_PASSWORD');
            }

            $encryption = $this->config->string('MAIL_ENCRYPTION', 'tls');
            if ($encryption === 'tls') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl') {
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $mailer->setFrom(
                $this->config->string('MAIL_FROM_ADDRESS', 'no-reply@ecommerce.local'),
                $this->config->string('MAIL_FROM_NAME', 'E-Commerce'),
            );
            $mailer->addAddress($toEmail, $toName);
            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body = $htmlBody;
            $mailer->AltBody = strip_tags($htmlBody);

            $mailer->send();
        } catch (PHPMailerException $e) {
            $this->logger->error('E-posta gönderilemedi', [
                'to' => $toEmail,
                'subject' => $subject,
                'error' => $mailer->ErrorInfo,
            ]);
        }
    }
}
