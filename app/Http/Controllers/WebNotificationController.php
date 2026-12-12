<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class WebNotificationController extends Controller
{
    public function index(Request $request)
    {
        $account = $request->user();
        if ($request->expectsJson()) {
            $keys = $request->validate(['events' => ['sometimes', 'array', 'max:16'], 'events.*' => ['required', 'uuid']])['events'] ?? [];
            $items = $account->notifications()->limit(8)->get()->map($this->serializeNotice(...));
            $live = $keys === [] ? [] : $account->unreadNotifications()
                ->whereIn('data->notice_key', $keys)->get()->map($this->serializeNotice(...));

            return response()->json([
                'items' => $items, 'unread' => $account->unreadNotifications()->count(), 'live' => $live,
            ])->header('Cache-Control', 'private, no-store');
        }

        return response()->view('account.notifications', [
            'notices' => $account->notifications()->paginate(15),
            'unread' => $account->unreadNotifications()->count(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, string $id)
    {
        $notice = $request->user()->notifications()->findOrFail($id);
        $notice->markAsRead();

        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->to($notice->data['url']);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->route('notifications.index');
    }

    private function serializeNotice(DatabaseNotification $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->data['title'],
            'body' => $item->data['body'],
            'url' => $item->data['url'],
            'unread' => $item->read_at === null,
            'time' => $item->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m H:i'),
            'read_url' => route('notifications.read', $item->id, false),
        ];
    }
}
