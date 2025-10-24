<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailService
{
    public MailerInterface $mailer;
    public string $supportEmail;

    public function sendSupportEmail(string $from, string $subject, string $message): void
    {
        $email = (new Email())
            ->from($from)
            ->to($this->supportEmail)
            ->subject($subject)
            ->text($message);

        $this->mailer->send($email);
    }

    public function getSupportEmail(): string
    {
        return $this->supportEmail;
    }
}
