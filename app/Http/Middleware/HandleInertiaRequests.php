<?php

namespace App\Http\Middleware;

use App\Domains\Comms\Models\Notification;
use App\Domains\Core\Models\AnneeScolaire;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();
        $activeYear = null;

        if ($user) {
            $activeYear = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
                ->where('statut', 'active')
                ->first(['id', 'code', 'statut']);
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id'               => $user->id,
                    'nom'              => $user->nom,
                    'prenom'           => $user->prenom,
                    'email'            => $user->email,
                    'etablissement_id' => $user->etablissement_id,
                    'roles'            => $user->getRoleNames(),
                    'permissions'      => $user->getAllPermissions()->pluck('name'),
                ] : null,
            ],
            'activeYear' => $activeYear,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info'    => fn () => $request->session()->get('info'),
            ],
            'notifications' => fn () => $user ? [
                'unread_count' => Notification::where('user_dest_id', $user->id)
                    ->where('canal', 'inapp')
                    ->whereIn('statut', ['queued', 'sent'])
                    ->count(),
                'recent' => Notification::where('user_dest_id', $user->id)
                    ->where('canal', 'inapp')
                    ->orderByDesc('created_at')
                    ->limit(5)
                    ->get(['id', 'titre', 'message', 'statut', 'created_at', 'objet_type', 'objet_id']),
            ] : ['unread_count' => 0, 'recent' => []],
        ];
    }
}
