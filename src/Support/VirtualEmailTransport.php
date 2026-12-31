<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Support;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/**
 * Discards only mail addressed solely to the reserved virtual email pool.
 *
 * Real email addresses (including password reset mails for accounts that have
 * one) pass through to the original SMTP transport untouched.
 */
final class VirtualEmailTransport implements TransportInterface
{
    public function __construct(
        private readonly TransportInterface $inner
    ) {
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $addresses = [];

        if ($envelope !== null) {
            $addresses = array_merge($addresses, $envelope->getRecipients());
        }

        if ($message instanceof Email) {
            foreach ([$message->getTo(), $message->getCc(), $message->getBcc()] as $list) {
                foreach ($list ?? [] as $address) {
                    $addresses[] = $address instanceof Address ? $address : new Address((string) $address);
                }
            }
        }

        if ($addresses === [] || ! $message instanceof Email) {
            return $this->inner->send($message, $envelope);
        }

        foreach ($addresses as $address) {
            $email = $address instanceof Address ? $address->getAddress() : (string) $address;
            if (! FakeEmail::isReserved($email)) {
                return $this->inner->send($message, $envelope);
            }
        }

        return null;
    }

    public function __toString(): string
    {
        return (string) $this->inner;
    }
}
