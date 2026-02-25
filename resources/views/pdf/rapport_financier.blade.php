<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1a1a; }
  .page { padding: 15mm 12mm; }

  .header { display: table; width: 100%; margin-bottom: 8mm; padding-bottom: 5mm; border-bottom: 3px solid #1e3a5f; }
  .header-left  { display: table-cell; vertical-align: middle; width: 60%; }
  .header-right { display: table-cell; vertical-align: top; text-align: right; width: 40%; }
  .school-name  { font-size: 13pt; font-weight: bold; color: #1e3a5f; }
  .school-sub   { font-size: 8pt; color: #6b7280; }
  .logo { max-height: 50px; max-width: 100px; margin-bottom: 3px; }
  .doc-title  { font-size: 14pt; font-weight: bold; color: #1e3a5f; letter-spacing: 1px; }
  .doc-sub    { font-size: 8pt; color: #6b7280; margin-top: 2px; }

  /* KPI cards */
  .cards { display: table; width: 100%; margin-bottom: 7mm; }
  .card  { display: table-cell; width: 25%; padding: 3mm 3mm 3mm 0; vertical-align: top; }
  .card-inner { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 3mm; text-align: center; }
  .card-label { font-size: 7pt; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 1mm; }
  .card-value { font-size: 11pt; font-weight: bold; color: #1e3a5f; }
  .card-value.green  { color: #16a34a; }
  .card-value.red    { color: #dc2626; }
  .card-value.amber  { color: #d97706; }

  /* Section */
  .section { font-size: 8pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #1e3a5f; margin: 6mm 0 3mm; border-left: 3px solid #1e3a5f; padding-left: 3mm; }

  /* Tables */
  table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; font-size: 8pt; }
  th { background: #1e3a5f; color: white; padding: 3px 5px; text-align: left; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.5px; }
  td { padding: 3px 5px; border-bottom: 1px solid #f1f5f9; }
  tr:nth-child(even) td { background: #f8fafc; }
  .text-right { text-align: right; }
  .text-center { text-align: center; }
  tfoot td { border-top: 2px solid #e5e7eb; font-weight: bold; background: #f8fafc; }

  /* Status badge */
  .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 7pt; }
  .badge-red    { background: #fee2e2; color: #dc2626; }
  .badge-amber  { background: #fef3c7; color: #d97706; }
  .badge-green  { background: #dcfce7; color: #16a34a; }

  .footer { margin-top: 10mm; padding-top: 4mm; border-top: 1px solid #e5e7eb; font-size: 8pt; color: #6b7280; text-align: center; }
  .page-num { text-align: center; font-size: 7pt; color: #9ca3af; margin-top: 2mm; }
</style>
</head>
<body>
<div class="page">

  <!-- En-tête -->
  <div class="header">
    <div class="header-left">
      @if(!empty($logoBase64))<img src="{{ $logoBase64 }}" class="logo" alt="logo"><br>@endif
      <div class="school-name">{{ $etablissement?->nom ?? 'Kelasi School' }}</div>
      <div class="school-sub">{{ $etablissement?->adresse }}</div>
    </div>
    <div class="header-right">
      <div class="doc-title">RAPPORT FINANCIER</div>
      <div class="doc-sub">Année scolaire : {{ $annee?->code }}</div>
      <div class="doc-sub" style="margin-top:2px;">Généré le {{ now()->format('d/m/Y à H:i') }}</div>
      <div class="doc-sub">Par : {{ $generePar }}</div>
    </div>
  </div>

  <!-- KPIs résumé -->
  <div class="cards">
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Total facturé</div>
        <div class="card-value">{{ number_format($kpis['total_facture'], 0, ',', ' ') }} XAF</div>
      </div>
    </div>
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Total encaissé</div>
        <div class="card-value green">{{ number_format($kpis['total_encaisse'], 0, ',', ' ') }} XAF</div>
      </div>
    </div>
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Impayés</div>
        <div class="card-value red">{{ number_format($kpis['montant_impayes'], 0, ',', ' ') }} XAF</div>
      </div>
    </div>
    <div class="card">
      <div class="card-inner">
        <div class="card-label">Taux recouvrement</div>
        <div class="card-value {{ $kpis['taux_recouvrement'] >= 80 ? 'green' : ($kpis['taux_recouvrement'] >= 50 ? 'amber' : 'red') }}">
          {{ $kpis['taux_recouvrement'] }}%
        </div>
      </div>
    </div>
  </div>

  <!-- Tableau des impayeurs -->
  <div class="section">Top impayeurs ({{ count($impayeurs) }})</div>
  <table>
    <thead>
      <tr>
        <th>Élève</th>
        <th>Classe</th>
        <th class="text-right">Montant dû</th>
        <th class="text-right">Payé</th>
        <th class="text-right">Solde</th>
        <th>Statut</th>
        <th>Échéance</th>
        <th class="text-right">Retard (j)</th>
      </tr>
    </thead>
    <tbody>
      @forelse($impayeurs as $f)
        @php
          $solde = ($f['montant_du'] ?? 0) - ($f['montant_paye'] ?? 0);
          $retard = $f['jours_retard'] ?? 0;
        @endphp
        <tr>
          <td>{{ $f['eleve_nom'] }}</td>
          <td>{{ $f['classe'] }}</td>
          <td class="text-right">{{ number_format($f['montant_du'], 0, ',', ' ') }}</td>
          <td class="text-right">{{ number_format($f['montant_paye'], 0, ',', ' ') }}</td>
          <td class="text-right" style="font-weight:bold;color:#dc2626;">{{ number_format($solde, 0, ',', ' ') }}</td>
          <td>
            @if($f['statut'] === 'emise')
              <span class="badge badge-red">Impayée</span>
            @elseif($f['statut'] === 'partielle')
              <span class="badge badge-amber">Partielle</span>
            @else
              <span class="badge">{{ $f['statut'] }}</span>
            @endif
          </td>
          <td>{{ $f['date_echeance'] }}</td>
          <td class="text-right {{ $retard > 0 ? 'red' : '' }}" style="{{ $retard > 0 ? 'color:#dc2626;' : '' }}">
            {{ $retard > 0 ? $retard : '—' }}
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="text-center" style="color:#9ca3af;padding:6px;">Aucun impayé</td></tr>
      @endforelse
    </tbody>
    @if(count($impayeurs) > 0)
    <tfoot>
      <tr>
        <td colspan="4">TOTAL IMPAYÉS</td>
        <td class="text-right" style="color:#dc2626;">{{ number_format(collect($impayeurs)->sum(fn($f) => ($f['montant_du'] - $f['montant_paye'])), 0, ',', ' ') }} XAF</td>
        <td colspan="3"></td>
      </tr>
    </tfoot>
    @endif
  </table>

  <div class="footer">
    Rapport généré le {{ now()->format('d/m/Y à H:i') }} par {{ $generePar }} — {{ $etablissement?->nom }}
  </div>

</div>
</body>
</html>
