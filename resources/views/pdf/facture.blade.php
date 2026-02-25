<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1a1a; }
  .page { padding: 20mm 18mm; position: relative; }

  /* Watermark */
  .watermark {
    position: fixed; top: 50%; left: 50%;
    transform: translate(-50%, -50%) rotate(-30deg);
    font-size: 60pt; font-weight: bold; color: rgba(200,0,0,0.07);
    letter-spacing: 8px; white-space: nowrap; z-index: 0;
  }

  /* Header */
  .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10mm; padding-bottom: 5mm; border-bottom: 2px solid #e5e7eb; }
  .school-name { font-size: 14pt; font-weight: bold; color: #1e3a5f; }
  .school-sub  { font-size: 8pt; color: #6b7280; margin-top: 2px; }
  .logo        { max-height: 50px; max-width: 100px; }
  .doc-title   { text-align: right; }
  .doc-ref     { font-size: 16pt; font-weight: bold; color: #1e3a5f; font-family: monospace; }
  .doc-label   { font-size: 8pt; color: #6b7280; text-transform: uppercase; letter-spacing: 1px; }

  /* Info blocks */
  .info-grid { display: table; width: 100%; margin-bottom: 7mm; }
  .info-col  { display: table-cell; width: 50%; vertical-align: top; }
  .info-box  { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 4mm; }
  .info-label { font-size: 7pt; text-transform: uppercase; letter-spacing: 0.5px; color: #9ca3af; margin-bottom: 1mm; }
  .info-value { font-size: 9pt; color: #1a1a1a; }
  .info-value.big { font-size: 11pt; font-weight: bold; }

  /* Status badge */
  .badge { display: inline-block; padding: 1px 6px; border-radius: 10px; font-size: 7.5pt; font-weight: bold; }
  .badge-brouillon  { background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; }
  .badge-emise      { background: #dbeafe; color: #1d4ed8; border: 1px solid #bfdbfe; }
  .badge-partielle  { background: #fef3c7; color: #d97706; border: 1px solid #fde68a; }
  .badge-payee      { background: #d1fae5; color: #059669; border: 1px solid #6ee7b7; }
  .badge-annulee    { background: #fee2e2; color: #dc2626; border: 1px solid #fca5a5; }

  /* Dates row */
  .dates-row { display: table; width: 100%; margin-bottom: 7mm; }
  .date-cell { display: table-cell; width: 33%; font-size: 8pt; color: #4b5563; }
  .date-cell strong { display: block; color: #111827; }

  /* Tables */
  table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; font-size: 8.5pt; }
  th { background: #1e3a5f; color: white; padding: 4px 6px; text-align: left; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.5px; }
  td { padding: 4px 6px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
  tr:hover td { background: #f8fafc; }
  .text-right { text-align: right; }
  tfoot td { border-top: 2px solid #e5e7eb; font-weight: bold; padding-top: 5px; }
  .subtotal td { font-style: italic; color: #6b7280; border-bottom: none; }

  /* Solde */
  .solde-box { margin: 5mm 0; padding: 4mm 6mm; border-radius: 4px; display: table; width: 100%; }
  .solde-box.due   { background: #fef2f2; border: 1px solid #fca5a5; }
  .solde-box.paid  { background: #f0fdf4; border: 1px solid #86efac; }
  .solde-label { display: table-cell; font-size: 9pt; color: #6b7280; vertical-align: middle; }
  .solde-value { display: table-cell; text-align: right; font-size: 14pt; font-weight: bold; vertical-align: middle; }
  .solde-value.due  { color: #dc2626; }
  .solde-value.paid { color: #16a34a; }

  /* Mode badges */
  .mode-badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7pt; background: #e0f2fe; color: #0369a1; }

  /* Footer */
  .footer { margin-top: 15mm; padding-top: 5mm; border-top: 1px solid #e5e7eb; display: table; width: 100%; font-size: 8pt; color: #6b7280; }
  .sig-block { display: table-cell; width: 50%; text-align: center; }
  .sig-line  { border-top: 1px solid #9ca3af; width: 80%; margin: 8mm auto 2mm; }
  .page-num  { text-align: center; font-size: 7pt; color: #9ca3af; margin-top: 3mm; }

  /* Section title */
  .section-title { font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #4b5563; margin-bottom: 3mm; margin-top: 6mm; border-left: 3px solid #1e3a5f; padding-left: 3mm; }
</style>
</head>
<body>
<div class="page">

  @if($facture->statut === 'brouillon')
    <div class="watermark">BROUILLON</div>
  @elseif($facture->statut === 'annulee')
    <div class="watermark">ANNULÉE</div>
  @endif

  <!-- En-tête -->
  <div class="header">
    <div>
      @if($logoBase64)
        <img src="{{ $logoBase64 }}" class="logo" alt="logo"><br><br>
      @endif
      <div class="school-name">{{ $etablissement?->nom ?? 'Kelasi School' }}</div>
      <div class="school-sub">
        @if($etablissement?->adresse){{ $etablissement->adresse }}@endif
        @if($etablissement?->telephone) · {{ $etablissement->telephone }}@endif
      </div>
    </div>
    <div class="doc-title">
      <div class="doc-label">Facture</div>
      <div class="doc-ref">{{ $facture->reference }}</div>
      <div style="margin-top:3px;">
        <span class="badge badge-{{ $facture->statut }}">
          @php $labels=['brouillon'=>'Brouillon','emise'=>'Émise','partielle'=>'Partielle','payee'=>'Payée','annulee'=>'Annulée']; @endphp
          {{ $labels[$facture->statut] ?? $facture->statut }}
        </span>
      </div>
    </div>
  </div>

  <!-- Infos élève + dates -->
  <div class="info-grid">
    <div class="info-col" style="padding-right: 4mm;">
      <div class="info-box">
        <div class="info-label">Facturé à</div>
        <div class="info-value big">{{ $facture->eleve?->prenom }} {{ $facture->eleve?->nom }}</div>
        <div class="info-value">Matricule : <strong>{{ $facture->eleve?->matricule }}</strong></div>
        <div class="info-value">Classe : {{ $facture->inscription?->classe?->libelle }}</div>
        <div class="info-value">Année : {{ $facture->annee_scolaire?->code }}</div>
      </div>
    </div>
    <div class="info-col" style="padding-left: 4mm;">
      <div class="info-box">
        <div class="info-label">Détails de la facture</div>
        <div class="info-value">Date d'émission : <strong>{{ $facture->date_emission?->format('d/m/Y') }}</strong></div>
        @if($facture->date_echeance)
          <div class="info-value">Échéance : <strong>{{ $facture->date_echeance->format('d/m/Y') }}</strong></div>
        @endif
        <div class="info-value">Créé par : {{ $facture->user?->prenom }} {{ $facture->user?->nom }}</div>
      </div>
    </div>
  </div>

  <!-- Tableau des frais -->
  <div class="section-title">Détail des frais</div>
  <table>
    <thead>
      <tr>
        <th>Frais</th>
        <th>Périodicité</th>
        <th class="text-right">Montant</th>
      </tr>
    </thead>
    <tbody>
      @forelse($tarifications as $t)
        <tr>
          <td><strong>{{ $t->frais?->libelle }}</strong></td>
          <td>{{ $t->frais?->periodicite }}</td>
          <td class="text-right">{{ number_format($t->montant, 0, ',', ' ') }} XAF</td>
        </tr>
      @empty
        <tr><td colspan="3" style="text-align:center;color:#9ca3af;">Aucun frais associé</td></tr>
      @endforelse
    </tbody>
    <tfoot>
      <tr>
        <td colspan="2">Sous-total</td>
        <td class="text-right">{{ number_format($facture->montant_total, 0, ',', ' ') }} XAF</td>
      </tr>
      @if($facture->montant_remise > 0)
        <tr class="subtotal">
          <td colspan="2">Remise</td>
          <td class="text-right">- {{ number_format($facture->montant_remise, 0, ',', ' ') }} XAF</td>
        </tr>
        <tr>
          <td colspan="2"><strong>Net à payer</strong></td>
          <td class="text-right"><strong>{{ number_format($facture->montant_du, 0, ',', ' ') }} XAF</strong></td>
        </tr>
      @endif
    </tfoot>
  </table>

  <!-- Paiements reçus -->
  @if($facture->paiements->where('statut','valide')->count() > 0)
    <div class="section-title">Paiements reçus</div>
    <table>
      <thead>
        <tr>
          <th>Date</th>
          <th>Réf. reçu</th>
          <th>Mode</th>
          <th>Encaisseur</th>
          <th class="text-right">Montant</th>
        </tr>
      </thead>
      <tbody>
        @foreach($facture->paiements->where('statut','valide') as $p)
          <tr>
            <td>{{ $p->date_paiement?->format('d/m/Y') }}</td>
            <td style="font-family:monospace;font-size:8pt;">{{ $p->numero_recu }}</td>
            <td>
              @php $modes=['cash'=>'Espèces','mobile_money'=>'Mobile Money','carte'=>'Carte','virement'=>'Virement','cheque'=>'Chèque']; @endphp
              <span class="mode-badge">{{ $modes[$p->mode] ?? $p->mode }}</span>
            </td>
            <td>{{ $p->encaisseur?->prenom }} {{ $p->encaisseur?->nom }}</td>
            <td class="text-right">{{ number_format($p->montant, 0, ',', ' ') }} XAF</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <td colspan="4">Total encaissé</td>
          <td class="text-right">{{ number_format($facture->montant_paye, 0, ',', ' ') }} XAF</td>
        </tr>
      </tfoot>
    </table>
  @endif

  <!-- Solde -->
  @php $solde = max(0, $facture->montant_du - $facture->montant_paye); @endphp
  <div class="solde-box {{ $solde > 0 ? 'due' : 'paid' }}">
    <div class="solde-label">{{ $solde > 0 ? 'Reste à payer' : 'Solde soldé' }}</div>
    <div class="solde-value {{ $solde > 0 ? 'due' : 'paid' }}">
      {{ number_format($solde, 0, ',', ' ') }} XAF
    </div>
  </div>

  @if($facture->notes)
    <div class="section-title">Notes</div>
    <p style="font-size:8pt;color:#4b5563;font-style:italic;">{{ $facture->notes }}</p>
  @endif

  <!-- Signatures -->
  <div class="footer">
    <div class="sig-block">
      <div class="sig-line"></div>
      <div>Signature du comptable</div>
    </div>
    <div class="sig-block">
      <div class="sig-line"></div>
      <div>Signature du parent / tuteur</div>
    </div>
  </div>
  <div class="page-num">Document généré le {{ now()->format('d/m/Y à H:i') }}</div>

</div>
</body>
</html>
