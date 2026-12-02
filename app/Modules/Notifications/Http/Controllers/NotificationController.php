<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Actions\OpenNotification;
use App\Modules\Notifications\Http\Requests\NotificationFilterRequest;
use App\Modules\Notifications\Services\NotificationInbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController
{
    // Displays the role-appropriate paginated notification inbox.
    public function index(NotificationFilterRequest $request, NotificationInbox $inbox): View
    {
        $user = $request->user();
        if ($user->role === 'student') {
            $items = $inbox->query($user)->paginate(config('kidlink.notifications.page_size'))->through(
                // Includes the English message for browsers without a voice in the chosen language.
                fn ($item) => $inbox->present($item) + ['english' => $inbox->message($item, 'en')]
            );
            $inbox->markAll($user);

            return view('notifications.child', compact('items'));
        }

        $unread = $request->boolean('unread');
        $items = $inbox->page($user, $unread);

        return view('notifications.index', compact('items', 'unread'));
    }

    // Provides the signed-in user's current count and latest entries without caching.
    public function summary(Request $request, NotificationInbox $inbox): JsonResponse
    {
        return response()->json($inbox->summary($request->user()))->header('Cache-Control', 'private, no-store');
    }

    // Opens and marks read one notification belonging to the signed-in user.
    public function open(Request $request, string $id, OpenNotification $open): RedirectResponse
    {
        return $open->execute($request->user(), $id);
    }

    // Marks every eligible notification for the signed-in account read.
    public function markAll(Request $request, NotificationInbox $inbox): RedirectResponse
    {
        $inbox->markAll($request->user());

        return to_route('notifications.index');
    }
}
