<?php

namespace App\Domain\Shared\Services;

use App\Domain\Staff\Models\Notification;
use App\Events\PortalNotificationCreated;
use App\Models\User;

class NotificationService
{
    public function send(
        User $user,
        string $category,
        string $title,
        string $body,
        ?string $actionUrl = null,
        array $data = [],
        array $channels = ['in_app']
    ): Notification {
        $notification = null;

        foreach ($channels as $channel) {
            $record = Notification::create([
                'user_id' => $user->id,
                'channel' => $channel,
                'category' => $category,
                'title' => $title,
                'body' => $body,
                'action_url' => $actionUrl,
                'data' => $data,
                'sent_at' => now(),
            ]);

            if ($channel === 'in_app') {
                $notification = $record;
            }
        }

        if ($notification) {
            event(new PortalNotificationCreated($notification));
        }

        return $notification ?? Notification::where('user_id', $user->id)->latest()->first();
    }

    public function notifyRole(string $role, string $category, string $title, string $body, ?string $actionUrl = null, array $data = []): void
    {
        User::role($role)->where('is_active', true)->each(function (User $user) use ($category, $title, $body, $actionUrl, $data) {
            $this->send($user, $category, $title, $body, $actionUrl, $data, ['in_app']);
        });
    }
}
