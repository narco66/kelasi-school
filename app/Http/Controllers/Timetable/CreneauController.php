<?php

namespace App\Http\Controllers\Timetable;

use App\Domains\Core\Models\AnneeScolaire;
use App\Domains\Timetable\Models\CreneauHoraire;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CreneauController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('edt.view');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->first();

        $creneaux = $anneeActive
            ? CreneauHoraire::where('etablissement_id', $etablissementId)
                ->where('annee_scolaire_id', $anneeActive->id)
                ->orderBy('jour_semaine')
                ->orderBy('heure_debut')
                ->get()
            : collect();

        return Inertia::render('Timetable/Creneaux', [
            'creneaux'    => $creneaux,
            'anneeActive' => $anneeActive,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('edt.create');

        $etablissementId = auth()->user()->etablissement_id;

        $anneeActive = AnneeScolaire::where('etablissement_id', $etablissementId)
            ->where('statut', 'active')
            ->firstOrFail();

        $validated = $request->validate([
            'jour_semaine' => 'required|integer|between:1,6',
            'heure_debut'  => 'required|date_format:H:i',
            'heure_fin'    => 'required|date_format:H:i|after:heure_debut',
            'libelle'      => 'nullable|string|max:50',
        ]);

        CreneauHoraire::create(array_merge($validated, [
            'etablissement_id'  => $etablissementId,
            'annee_scolaire_id' => $anneeActive->id,
        ]));

        return back()->with('success', 'Créneau horaire créé.');
    }

    public function update(Request $request, CreneauHoraire $creneau): RedirectResponse
    {
        $this->authorize('edt.edit');
        abort_if($creneau->etablissement_id !== auth()->user()->etablissement_id, 403);

        $validated = $request->validate([
            'jour_semaine' => 'required|integer|between:1,6',
            'heure_debut'  => 'required|date_format:H:i',
            'heure_fin'    => 'required|date_format:H:i|after:heure_debut',
            'libelle'      => 'nullable|string|max:50',
        ]);

        $creneau->update($validated);

        return back()->with('success', 'Créneau horaire mis à jour.');
    }

    public function destroy(CreneauHoraire $creneau): RedirectResponse
    {
        $this->authorize('edt.edit');
        abort_if($creneau->etablissement_id !== auth()->user()->etablissement_id, 403);

        $creneau->delete();

        return back()->with('success', 'Créneau horaire supprimé.');
    }
}
