<?php

namespace App\Http\Controllers;

use App\Domains\Comms\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(): Response
    {
        $notifications = Notification::where('user_dest_id', auth()->id())
            ->where('canal', 'inapp')
            ->orderByDesc('created_at')
            ->paginate(20);

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Notification $notification): RedirectResponse
    {
        abort_if($notification->user_dest_id !== auth()->id(), 403);

        $notification->update([
            'statut'        => 'read',
            'date_lecture'  => now(),
        ]);

        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        Notification::where('user_dest_id', auth()->id())
            ->where('canal', 'inapp')
            ->whereIn('statut', ['queued', 'sent'])
            ->update([
                'statut'       => 'read',
                'date_lecture' => now(),
            ]);

        return back();
    }
}
