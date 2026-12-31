<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Providers;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Notification\NotificationMailer;
use Illuminate\Contracts\Container\Container;
use Illuminate\Mail\Mailer as IlluminateMailer;
use ReflectionProperty;
use Symfony\Component\Mailer\Transport\TransportInterface;
use TacraftSociality\OauthCore\Support\GuardedNotificationMailer;
use TacraftSociality\OauthCore\Support\VirtualEmailTransport;

/**
 * Wraps the Symfony transport so mail to the reserved virtual domain is
 * dropped while real email addresses still reach SMTP.
 *
 * Flarum core binds 'symfony.mailer.transport' and 'mailer' (no
 * 'mail.manager'): both are covered here.
 */
class MailSinkBootProvider extends AbstractServiceProvider
{
    public function boot(Container $container): void
    {
        $container->bind(NotificationMailer::class, GuardedNotificationMailer::class);

        try {
            if ($container->bound('symfony.mailer.transport')) {
                $original = $container->make('symfony.mailer.transport');
                if ($original instanceof TransportInterface && ! $original instanceof VirtualEmailTransport) {
                    $container->instance('symfony.mailer.transport', new VirtualEmailTransport($original));
                }
            }

            if ($container->bound('mailer')) {
                $mailer = $container->make('mailer');
                if ($mailer instanceof IlluminateMailer) {
                    $property = new ReflectionProperty(IlluminateMailer::class, 'transport');
                    $original = $property->getValue($mailer);
                    if ($original instanceof TransportInterface && ! $original instanceof VirtualEmailTransport) {
                        $property->setValue($mailer, new VirtualEmailTransport($original));
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('OAuth Core: failed to wrap mail transport: '.$e->getMessage());
        }
    }
}
