<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1a1a; }
  .page { padding: 18mm 15mm; }

  .header { display: table; width: 100%; margin-bottom: 8mm; padding-bottom: 5mm; border-bottom: 3px solid #1e3a5f; }
  .header-left  { display: table-cell; vertical-align: middle; width: 60%; }
  .header-right { display: table-cell; vertical-align: top; text-align: right; width: 40%; }
  .school-name  { font-size: 14pt; font-weight: bold; color: #1e3a5f; }
  .school-sub   { font-size: 8pt; color: #6b7280; }
  .logo { max-height: 50px; max-width: 100px; margin-bottom: 3px; }
  .doc-title  { font-size: 15pt; font-weight: bold; color: #1e3a5f; letter-spacing: 1px; }
  .doc-date   { font-size: 9pt; color: #6b7280; margin-top: 2px; }

  /* Summary cards */
  .cards { display: table; width: 100%; margin-bottom: 7mm; }
  .card  { display: table-cell; width: 25%; padding: 3mm 3mm 3mm 0; vertical-align: top; }
  .card-inner { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 3mm; text-align: center; }
  .card-label { font-size: 7pt; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 1mm; }
  .card-value { font-size: 11pt; font-weight: bold; color: #1e3a5f; }
  .card-value.green  { color: #16a34a; }
  .card-value.red    { color: #dc2626; }
  .card-value.amber  { color: #d97706; }

  /* Info table */
  .info-table { width: 100%; margin-bottom: 6mm; font-size: 8.5pt; }
  .info-table td { padding: 2px 4px; }
  .info-label { color: #9ca3af; width: 35%; text-transform: uppercase; font-size: 7.5pt; letter-spacing: 0.5px; }

  /* Section title */
  .section { font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #1e3a5f; margin: 6mm 0 3mm; border-left: 3px solid #1e3a5f; padding-left: 3mm; }

  /* Tables */
  table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; font-size: 8pt; }
  th { background: #1e3a5f; color: white; padding: 3px 5px; text-align: left; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.5px; }
  td { padding: 3px 5px; border-bottom: 1px solid #f1f5f9; }
  tr:nth-child(even) td { background: #f8fafc; }
  .text-right { text-align: right; }
  tfoot td { border-top: 2px solid #e5e7eb; font-weight: bold; background: #f8fafc; }

  /* Mode breakdown */
  .mode-row { display: table-row; }
  .mode-table { display: table; width: 60%; margin: 0 auto; }
  .mode-cell { display: table-cell; padding: 2mm 4mm; }
  .mode-name  { font-size: 8.5pt; }
  .mode-amt   { text-align: right; font-weight: bold; color: #16a34a; }

  /* Reconciliation */
  .recon { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 4mm; margin-bottom: 6mm; }
  .recon-row  { display: table; width: 100%; margin-bottom: 2px; font-size: 8.5pt; }
  .recon-l    { display: table-cell; color: #4b5563; }
  .recon-r    { display: table-cell; text-align: right; font-weight: bold; }
  .recon-divider { border-top: 1px dashed #d1d5db; margin: 2mm 0; }
  .recon-r.ecart-ok  { color: #16a34a; }
  .recon-r.ecart-nok { color: #dc2626; }

  /* Mode badge */
  .mode-badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7pt; background: #e0f2fe; color: #0369a1; }

  .footer { margin-top: 12mm; padding-top: 4mm; border-top: 1px solid #e5e7eb; display: table; width: 100%; font-size: 8pt; color: #6b7280; }
  .sig-block { display: table-cell; width: 50%; text-align: center; }
  .sig-line  { border-top: 1px solid #9ca3af; width: 80%; margin: 7mm auto 2mm; }
  .page-num  { text-align: center; font-size: 7pt; color: #9ca3af; margin-top: 3mm; }
</style>
</head>
<body>
<div class="page">

  <!-- En-tête -->
  <div class="header">
    <div class="header-left">
      @if($logoBase64)<img src="{{ $logoBase64 }}" class="logo" alt="logo"><br>@endif
      <div class="school-name">{{ $etablissement?->nom ?? 'Kelasi School' }}</div>
      <div class="school-sub">{{ $etablissement?->adresse }}</div>
    </div>
    <div class="header-right">
      <div class="doc-title">RAPPORT DE CAISSE</div>
      <div class="doc-date">{{ $caisse->date_ouverture->format('d/m/Y') }}</div>
      <div style="margin-top:3px;font-size:8pt;color:#6b7280;">
        Réf : CAISSE-{{ $caisse->date_ouverture->format('Y') }}-{{ str_pad($caisse->id, 4, '0', STR_PAD_LEFT) }}
      </div>
    </div>
  </div>

  <!-- Infos session -->
  <table class="info-table" style="margin-bottom:5mm;">
    <tr>
      <td class="info-label">Ouvert par</td>
      <td><strong>{{ $caisse->ouvreur?->prenom }} {{ $caisse->ouvreur?->nom }}</strong></td>
      <td class="info-label">Date ouverture</td>
      <td><strong>{{ $caisse->date_ouverture->format('d/m/Y') }}</strong></td>
    </tr>
    @if($caisse->statut === 'fermee')
    <tr>
      <td class="info-label">Fermé par</td>
      <td><strong>{{ $caisse->fermeur?->prenom ?? '—' }} {{ $caisse->fermeur?->nom }}</strong></td>
      <td class="info-label">Date fermeture</td>
      <td><strong>{{ $caisse->date_fermeture?->format('d/m/Y') ?? '—' }}</strong></td>
    </tr>
    @endif
    <tr>
      <td class="info-label">Statut</td>
      <td colspan="3">
        @if($caisse->statut === 'ouverte')
          <span style="color:#d97706;font-weight:bold;">● OUVERTE</span>
        @else
          <span style="color:#16a34a;font-weight:bold;">✔ FERMÉE</span>
        @endif
      </td>
    </tr>
  </table>

  <!-- Cards résumé -->
  <div class="cards">
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Fonds d'ouverture</div>
        <div class="card-value">{{ number_format($caisse->montant_ouverture, 0, ',', ' ') }} XAF</div>
      </div>
    </div>
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Total encaissé</div>
        <div class="card-value green">{{ number_format($totalEncaisse, 0, ',', ' ') }} XAF</div>
      </div>
    </div>
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Transactions</div>
        <div class="card-value">{{ $paiements->count() }}</div>
      </div>
    </div>
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Fonds comptés</div>
        @if($caisse->montant_fermeture !== null)
          <div class="card-value {{ $ecart !== null && abs($ecart) > 0.01 ? 'red' : 'green' }}">
            {{ number_format($caisse->montant_fermeture, 0, ',', ' ') }} XAF
          </div>
        @else
          <div class="card-value amber">En cours</div>
        @endif
      </div>
    </div>
  </div>

  <!-- Récapitulatif par mode -->
  <div class="section">Récapitulatif par mode de paiement</div>
  <table>
    <thead>
      <tr>
        <th>Mode</th>
        <th class="text-right">Nombre</th>
        <th class="text-right">Total</th>
      </tr>
    </thead>
    <tbody>
      @php $modes=['cash'=>'Espèces','mobile_money'=>'Mobile Money','carte'=>'Carte bancaire','virement'=>'Virement','cheque'=>'Chèque']; @endphp
      @forelse($statsByMode as $mode => $data)
        <tr>
          <td><span class="mode-badge">{{ $modes[$mode] ?? $mode }}</span></td>
          <td class="text-right">{{ $data['count'] ?? 0 }}</td>
          <td class="text-right">{{ number_format($data['total'] ?? $data, 0, ',', ' ') }} XAF</td>
        </tr>
      @empty
        <tr><td colspan="3" style="text-align:center;color:#9ca3af;">Aucun paiement</td></tr>
      @endforelse
    </tbody>
    <tfoot>
      <tr>
        <td>TOTAL</td>
        <td class="text-right">{{ $paiements->count() }}</td>
        <td class="text-right">{{ number_format($totalEncaisse, 0, ',', ' ') }} XAF</td>
      </tr>
    </tfoot>
  </table>

  <!-- Réconciliation caisse -->
  @if($caisse->statut === 'fermee')
  <div class="section">Réconciliation (espèces)</div>
  <div class="recon">
    @php $totalCash = $paiements->where('mode','cash')->sum('montant'); @endphp
    <div class="recon-row">
      <div class="recon-l">Fonds d'ouverture</div>
      <div class="recon-r">{{ number_format($caisse->montant_ouverture, 0, ',', ' ') }} XAF</div>
    </div>
    <div class="recon-row">
      <div class="recon-l">+ Encaissements espèces</div>
      <div class="recon-r">{{ number_format($totalCash, 0, ',', ' ') }} XAF</div>
    </div>
    <div class="recon-divider"></div>
    <div class="recon-row">
      <div class="recon-l"><strong>= Solde théorique</strong></div>
      <div class="recon-r"><strong>{{ number_format($caisse->montant_ouverture + $totalCash, 0, ',', ' ') }} XAF</strong></div>
    </div>
    <div class="recon-row">
      <div class="recon-l">Fonds comptés à la fermeture</div>
      <div class="recon-r">{{ number_format($caisse->montant_fermeture, 0, ',', ' ') }} XAF</div>
    </div>
    <div class="recon-divider"></div>
    @if($ecart !== null)
    <div class="recon-row">
      <div class="recon-l"><strong>Écart</strong></div>
      <div class="recon-r {{ abs($ecart) < 0.01 ? 'ecart-ok' : 'ecart-nok' }}">
        <strong>{{ $ecart >= 0 ? '+' : '' }}{{ number_format($ecart, 0, ',', ' ') }} XAF</strong>
        {{ abs($ecart) < 0.01 ? '✔ Correct' : ($ecart > 0 ? '⚠ Excédent' : '⚠ Manquant') }}
      </div>
    </div>
    @endif
  </div>
  @endif

  <!-- Tableau des paiements -->
  <div class="section">Détail des paiements ({{ $paiements->count() }})</div>
  <table>
    <thead>
      <tr>
        <th>N° Reçu</th>
        <th>Élève</th>
        <th>Mode</th>
        <th class="text-right">Montant</th>
      </tr>
    </thead>
    <tbody>
      @forelse($paiements as $p)
        <tr>
          <td style="font-family:monospace;font-size:7.5pt;">{{ $p->numero_recu }}</td>
          <td>{{ $p->facture?->eleve?->prenom }} {{ $p->facture?->eleve?->nom }}</td>
          <td><span class="mode-badge">{{ $modes[$p->mode] ?? $p->mode }}</span></td>
          <td class="text-right">{{ number_format($p->montant, 0, ',', ' ') }} XAF</td>
        </tr>
      @empty
        <tr><td colspan="4" style="text-align:center;color:#9ca3af;">Aucun paiement enregistré</td></tr>
      @endforelse
    </tbody>
    <tfoot>
      <tr>
        <td colspan="3">TOTAL</td>
        <td class="text-right">{{ number_format($totalEncaisse, 0, ',', ' ') }} XAF</td>
      </tr>
    </tfoot>
  </table>

  <!-- Signatures -->
  <div class="footer">
    <div class="sig-block">
      <div class="sig-line"></div>
      <div>Signature du caissier<br><small>{{ $caisse->ouvreur?->prenom }} {{ $caisse->ouvreur?->nom }}</small></div>
    </div>
    <div class="sig-block">
      <div class="sig-line"></div>
      <div>Signature du superviseur</div>
    </div>
  </div>
  <div class="page-num">Document généré le {{ now()->format('d/m/Y à H:i') }}</div>

</div>
</body>
</html>
