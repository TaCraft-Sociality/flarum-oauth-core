<?php

declare(strict_types=1);

namespace TacraftSociality\OauthCore\Providers;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Notification\NotificationSyncer;
use TacraftSociality\OauthCore\Support\InSiteOnlyEmailDriver;

/**
 * Replaces the registered 'email' notification driver with a no-op.
 *
 * NotificationSyncer holds driver instances in a static map populated at boot;
 * replacing the instance under 'email' stops queued mail jobs while leaving the
 * 'alert' driver untouched.
 */
class EmailDriverOverrideProvider extends AbstractServiceProvider
{
    public function boot(): void
    {
        NotificationSyncer::addNotificationDriver('email', new InSiteOnlyEmailDriver($this->container));
    }
}
