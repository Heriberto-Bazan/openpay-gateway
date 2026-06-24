<?php

declare(strict_types=1);

namespace App\Application\Notification;

interface NotificationChannelInterface
{
    public function notify(SendNotificationMessage $message): void;
}