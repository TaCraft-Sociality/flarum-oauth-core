<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Providers;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Notification\NotificationMailer;
use Illuminate\Contracts\Container\Container;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use TacraftSociality\OauthCore\Support\GuardedNotificationMailer;

/**
 * Rebinds the mail transport after core's MailServiceProvider has booted.
 *
 * Core's `mail.driver` is validated against SMTP settings during boot; binding
 * the Symfony transport to NullTransport here overrides the result for every
 * mailer resolved afterwards. NotificationMailer is also replaced so no
 * unsubscribe token is generated for a mail that will never be sent.
 */
class MailSinkBootProvider extends AbstractServiceProvider
{
    public function boot(Container $container): void
    {
        $sink = new NullTransport();

        $container->instance('symfony.mailer.transport', $sink);
        $container->instance(TransportInterface::class, $sink);
        $container->bind(NotificationMailer::class, GuardedNotificationMailer::class);
    }
}
