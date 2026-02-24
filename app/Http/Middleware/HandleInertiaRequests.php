<?php

namespace App\Http\Middleware;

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
        ];
    }
}
