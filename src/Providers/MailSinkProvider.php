<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Providers;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Notification\NotificationMailer;
use Symfony\Component\Mailer\Transport\NullTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;
use TacraftSociality\OauthCore\Support\GuardedNotificationMailer;

/**
 * Registers the no-op mail transport before core's MailServiceProvider reads
 * 'symfony.mailer.transport', and binds the guarded notification mailer.
 *
 * NullTransport is Symfony's built-in sink: every message is discarded without
 * touching an SMTP server, so no virtual address can ever produce a bounce.
 */
class MailSinkProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton('symfony.mailer.transport', fn (): TransportInterface => new NullTransport());
        $this->container->alias('symfony.mailer.transport', TransportInterface::class);
        $this->container->bind(NotificationMailer::class, GuardedNotificationMailer::class);
    }
}
