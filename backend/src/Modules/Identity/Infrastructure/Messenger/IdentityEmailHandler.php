<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Messenger;

use App\Modules\Identity\Application\Message\SendPasswordResetEmailMessage;
use App\Modules\Identity\Application\Message\SendVerificationEmailMessage;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class IdentityEmailHandler
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly string $frontendUrl,
        private readonly string $mailerFromAddress,
        private readonly string $mailerFromName,
    ) {
    }

    #[AsMessageHandler]
    public function handleVerification(SendVerificationEmailMessage $message): void
    {
        $verifyUrl = sprintf('%s/verify-email?token=%s', rtrim($this->frontendUrl, '/'), urlencode($message->plainToken));

        $email = (new Email())
            ->from(new Address($this->mailerFromAddress, $this->mailerFromName))
            ->to($message->email)
            ->subject($message->locale === 'en' ? 'Verify your ProfilATS email' : 'Confirmez votre adresse e-mail ProfilATS')
            ->text(sprintf(
                "Bonjour,\n\nVeuillez confirmer votre adresse e-mail en ouvrant le lien suivant (valable 24h) :\n%s\n\nSi vous n'êtes pas à l'origine de cette inscription, ignorez ce message.",
                $verifyUrl
            ));

        $this->mailer->send($email);
    }

    #[AsMessageHandler]
    public function handlePasswordReset(SendPasswordResetEmailMessage $message): void
    {
        $resetUrl = sprintf('%s/reset-password?token=%s', rtrim($this->frontendUrl, '/'), urlencode($message->plainToken));

        $email = (new Email())
            ->from(new Address($this->mailerFromAddress, $this->mailerFromName))
            ->to($message->email)
            ->subject($message->locale === 'en' ? 'Reset your ProfilATS password' : 'Réinitialisation de votre mot de passe ProfilATS')
            ->text(sprintf(
                "Bonjour,\n\nPour réinitialiser votre mot de passe (lien valable 30 minutes) :\n%s\n\nSi vous n'avez pas demandé cette réinitialisation, ignorez ce message.",
                $resetUrl
            ));

        $this->mailer->send($email);
    }
}
