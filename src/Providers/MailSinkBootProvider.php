<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Providers;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Notification\NotificationMailer;
use Flarum\Settings\SettingsRepositoryInterface;
use Illuminate\Contracts\Container\Container;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\MailManager;
use ReflectionProperty;
use Symfony\Component\Mailer\Transport\TransportInterface;
use TacraftSociality\OauthCore\Support\GuardedNotificationMailer;
use TacraftSociality\OauthCore\Support\VirtualEmailTransport;

/**
 * Re-wraps the mailer transport after core's MailServiceProvider has booted,
 * so any mailer resolved during boot is also guarded.
 */
class MailSinkBootProvider extends AbstractServiceProvider
{
    public function boot(Container $container): void
    {
        $container->bind(NotificationMailer::class, GuardedNotificationMailer::class);

        try {
            /** @var MailManager $manager */
            $manager = $container->make('mail.manager');
            $mailers = [];

            $property = new ReflectionProperty(Mailer::class, 'transport');
            $managerProperty = new ReflectionProperty($manager, 'mailers');
            foreach (array_keys($managerProperty->getValue($manager)) as $name) {
                $mailer = $manager->mailer($name);
                if ($mailer instanceof Mailer) {
                    $mailers[] = $mailer;
                }
            }

            $defaultMailer = $manager->mailer();
            if ($defaultMailer instanceof Mailer && ! in_array($defaultMailer, $mailers, true)) {
                $mailers[] = $defaultMailer;
            }

            foreach ($mailers as $mailer) {
                $original = $property->getValue($mailer);
                if ($original instanceof TransportInterface && ! $original instanceof VirtualEmailTransport) {
                    $property->setValue($mailer, new VirtualEmailTransport(
                        $original,
                        $container->make(SettingsRepositoryInterface::class)
                    ));
                }
            }
        } catch (\Throwable $e) {
            error_log('OAuth Core: failed to wrap mail transport: '.$e->getMessage());
        }
    }
}
