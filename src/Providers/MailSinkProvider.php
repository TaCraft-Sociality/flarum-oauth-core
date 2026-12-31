<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Providers;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Notification\NotificationMailer;
use TacraftSociality\OauthCore\Support\GuardedNotificationMailer;

/**
 * Binds the guarded notification mailer.
 *
 * The actual mail transport wrapping happens in MailSinkBootProvider, after
 * core's MailServiceProvider has built the mailer.
 */
class MailSinkProvider extends AbstractServiceProvider
{
    public function boot(): void
    {
        $this->container->bind(NotificationMailer::class, GuardedNotificationMailer::class);
    }
}
