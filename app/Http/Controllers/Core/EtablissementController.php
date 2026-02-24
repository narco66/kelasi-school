<?php

namespace App\Http\Controllers\Core;

use App\Domains\Audit\Models\AuditLog;
use App\Domains\Core\Models\Etablissement;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EtablissementController extends Controller
{
    public function edit(): Response
    {
        $this->authorize('etablissement.edit');

        $etablissement = Etablissement::where('id', auth()->user()->etablissement_id)->first();

        return Inertia::render('Core/Etablissement/Edit', [
            'etablissement' => $etablissement,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorize('etablissement.edit');

        $etablissement = Etablissement::findOrFail(auth()->user()->etablissement_id);

        $validated = $request->validate([
            'nom'                  => 'required|string|max:200',
            'sigle'                => 'nullable|string|max:30',
            'adresse'              => 'nullable|string|max:500',
            'ville'                => 'nullable|string|max:100',
            'pays'                 => 'nullable|string|max:100',
            'telephone'            => 'nullable|string|max:30',
            'email'                => 'nullable|email|max:200',
            'devise'               => 'nullable|string|max:10',
            'signataire_direction' => 'nullable|string|max:200',
            'signataire_titre'     => 'nullable|string|max:100',
            'logo'                 => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            if ($etablissement->logo_path) {
                Storage::delete($etablissement->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('etablissements/logos', 'public');
        }

        $old = $etablissement->toArray();
        unset($validated['logo']);
        $etablissement->update($validated);

        AuditLog::record('etablissement.update', 'Etablissement', $etablissement->id, $old, $etablissement->fresh()->toArray());

        return back()->with('success', 'Établissement mis à jour avec succès.');
    }
}
