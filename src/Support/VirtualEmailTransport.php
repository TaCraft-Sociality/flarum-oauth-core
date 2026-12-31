<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Support;

use Flarum\Settings\SettingsRepositoryInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/**
 * Discards only mail addressed solely to the reserved virtual email domain.
 *
 * Real email addresses (including password reset mails for accounts that have
 * one) pass through to the original SMTP transport untouched.
 */
final class VirtualEmailTransport implements TransportInterface
{
    public function __construct(
        private readonly TransportInterface $inner,
        private readonly SettingsRepositoryInterface $settings
    ) {
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $domain = $this->domain();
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

        foreach ($addresses as $address) {
            $email = $address instanceof Address ? $address->getAddress() : (string) $address;
            $at = strrpos(strtolower($email), '@');

            if ($at === false) {
                continue;
            }

            $recipientDomain = rtrim(substr(strtolower($email), $at + 1), '.');
            if ($recipientDomain !== $domain && ! str_ends_with($recipientDomain, '.'.$domain)) {
                return $this->inner->send($message, $envelope);
            }
        }

        if ($addresses === [] || ! $message instanceof Email) {
            return $this->inner->send($message, $envelope);
        }

        return null;
    }

    public function __toString(): string
    {
        return (string) $this->inner;
    }

    private function domain(): string
    {
        try {
            $value = $this->settings->get(FakeEmail::DOMAIN_SETTING);
        } catch (\Throwable) {
            $value = null;
        }

        if (is_string($value) && trim($value) !== '') {
            $normalized = rtrim(ltrim(strtolower(trim($value)), '@'), '.');
            if (preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $normalized) === 1) {
                return $normalized;
            }
        }

        return FakeEmail::LOCAL_DOMAIN;
    }
}
