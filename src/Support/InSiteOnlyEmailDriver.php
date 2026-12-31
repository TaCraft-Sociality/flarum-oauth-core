<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Support;

use Flarum\Notification\Blueprint\BlueprintInterface;
use Flarum\Notification\Driver\NotificationDriverInterface;
use Flarum\Notification\MailableInterface;
use Flarum\User\User;
use ReflectionClass;

/**
 * Replaces core's email notification driver with a no-op that still registers
 * the notification preferences.
 *
 * Alerts (in-site notifications) are unaffected: AlertNotificationDriver keeps
 * running and writes the Notification rows as usual. No SendEmailNotificationJob
 * is ever queued, so neither SMTP nor a queue worker has to touch a virtual
 * address.
 */
final readonly class InSiteOnlyEmailDriver implements NotificationDriverInterface
{
    public function send(BlueprintInterface $blueprint, array $users): void
    {
        // In-site only: never queue an email notification job.
    }

    public function registerType(string $blueprintClass, array $driversEnabledByDefault): void
    {
        if ((new ReflectionClass($blueprintClass))->implementsInterface(MailableInterface::class)) {
            User::registerPreference(
                User::getNotificationPreferenceKey($blueprintClass::getType(), 'email'),
                boolval(...),
                in_array('email', $driversEnabledByDefault)
            );
        }
    }
}
