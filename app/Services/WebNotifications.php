<?php

namespace App\Services;

use App\Enums\Role;
use App\Events\NotificationInboxUpdated;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class WebNotifications
{
    public function forRole(Role $role, ?int $assignee = null): array
    {
        return User::where('role', $role->value)
            ->when($assignee !== null, fn ($query) => $query->whereKey($assignee))
            ->pluck('id')->all();
    }

    public function send(array $userIds, string $title, string $body, string $url): void
    {
        $userIds = array_values(array_unique($userIds));
        if ($userIds === []) {
            return;
        }

        $noticeKey = (string) Str::uuid();
        $data = json_encode(compact('title', 'body', 'url') + ['notice_key' => $noticeKey], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $now = now();

        foreach (array_chunk($userIds, 100) as $recipients) {
            DB::table('notifications')->insert(array_map(fn (int $id) => [
                'id' => (string) Str::uuid(),
                'type' => 'web-notice',
                'notifiable_type' => (new User)->getMorphClass(),
                'notifiable_id' => $id,
                'data' => $data,
                'created_at' => $now,
                'updated_at' => $now,
            ], $recipients));
        }

        // The inbox remains available if the WebSocket server is temporarily offline.
        DB::afterCommit(function () use ($userIds, $noticeKey) {
            foreach (array_chunk($userIds, 100) as $recipients) {
                try {
                    event(new NotificationInboxUpdated($recipients, $noticeKey));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        });
    }
}
