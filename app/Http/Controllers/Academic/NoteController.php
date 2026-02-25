<?php

namespace App\Http\Controllers\Academic;

use App\Domains\Academic\Models\Evaluation;
use App\Domains\Academic\Models\Note;
use App\Domains\Academic\Models\NoteAuditLog;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function bulkSave(Request $request, Evaluation $evaluation): RedirectResponse
    {
        $this->authorize('enterNotes', $evaluation);

        $evaluation->loadMissing('classe');

        // Only brouillon allows note entry — soumis/valide/verrouille are all read-only
        abort_if(
            $evaluation->statut !== 'brouillon',
            422,
            'La saisie de notes n\'est possible qu\'en statut brouillon.'
        );

        $validated = $request->validate([
            'notes'                  => 'required|array',
            'notes.*.eleve_id'       => 'required|exists:eleves,id',
            'notes.*.valeur'         => 'nullable|numeric|min:0|max:' . $evaluation->bareme,
            'notes.*.code_absence'   => 'nullable|in:ABS,EXC,NE',
            'notes.*.appreciation'   => 'nullable|string|max:500',
            'notes.*.est_rattrapage' => 'boolean',
        ]);

        foreach ($validated['notes'] as $row) {
            $hasAbsence    = !empty($row['code_absence']);
            $newValeur     = $hasAbsence ? null : ($row['valeur'] ?? null);
            $newAbsence    = $hasAbsence ? $row['code_absence'] : null;
            $estRattrapage = (bool) ($row['est_rattrapage'] ?? false);

            // Snapshot existing note for audit comparison
            $existing = Note::where('evaluation_id', $evaluation->id)
                ->where('eleve_id', $row['eleve_id'])
                ->first();

            $noteChanged = $existing && (
                (string) $existing->valeur !== (string) $newValeur ||
                $existing->code_absence    !== $newAbsence
            );

            $note = Note::updateOrCreate(
                [
                    'evaluation_id' => $evaluation->id,
                    'eleve_id'      => $row['eleve_id'],
                ],
                [
                    'valeur'         => $newValeur,
                    'code_absence'   => $newAbsence,
                    'appreciation'   => $row['appreciation'] ?? null,
                    'est_rattrapage' => $estRattrapage,
                ]
            );

            $this->auditAction(
                $existing ? 'academic.note.update' : 'academic.note.create',
                $note,
                $existing ? $existing->toArray() : null,
                $note->fresh()->toArray(),
                $existing ? 'Saisie groupée notes' : null
            );

            // Write audit trail for modifications (not first-time entries)
            if ($noteChanged) {
                NoteAuditLog::create([
                    'note_id'          => $note->id,
                    'user_id'          => auth()->id(),
                    'ancienne_valeur'  => $existing->valeur,
                    'nouvelle_valeur'  => $newValeur,
                    'ancienne_absence' => $existing->code_absence,
                    'nouvelle_absence' => $newAbsence,
                    'justification'    => 'Modification manuelle via saisie groupée',
                    'ip'               => $request->ip(),
                ]);
            }
        }

        return back()->with('success', 'Notes enregistrées avec succès.');
    }
}
