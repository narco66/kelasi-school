<?php

namespace App\Http\Middleware;

use App\Domains\Core\Models\AnneeScolaire;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSchoolYear
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $activeYear = AnneeScolaire::where('etablissement_id', $user->etablissement_id)
                ->where('statut', 'active')
                ->exists();

            if (!$activeYear) {
                if ($request->inertia()) {
                    return Inertia::render('Errors/NoActiveYear')->toResponse($request);
                }
                return redirect()->route('annees-scolaires.index')
                    ->with('warning', 'Aucune année scolaire active. Veuillez en activer une.');
            }
        }

        return $next($request);
    }
}
