<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'DejaVu Sans', sans-serif;
    font-size: 8.5pt;
    color: #1a202c;
    background: #fff;
  }
  .page { padding: 8mm 10mm; }

  /* ── Header ── */
  .header-table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  .header-table td { vertical-align: middle; padding: 1px; }
  .school-name  { font-size: 12pt; font-weight: bold; color: #1a3a5c; }
  .school-meta  { font-size: 7.5pt; color: #555; }
  .edt-title {
    font-size: 11pt; font-weight: bold; text-align: center;
    background: #1a3a5c; color: #fff;
    padding: 3px 10px; border-radius: 3px;
    margin-bottom: 4mm;
  }
  .classe-info {
    font-size: 9pt; margin-bottom: 4mm; color: #4a5568;
  }
  .badge-brouillon { background: #d97706; }

  /* ── Grid ── */
  .edt-table { width: 100%; border-collapse: collapse; }
  .edt-table th, .edt-table td {
    border: 1px solid #cbd5e0; padding: 2px 4px;
    vertical-align: top;
  }
  .edt-table thead th {
    background: #1a3a5c; color: #fff;
    font-size: 8pt; text-align: center; padding: 4px;
  }
  .edt-table thead th.time-col {
    width: 55px; background: #2d4a7c;
  }
  .edt-table tbody .time-label {
    background: #f7fafc; text-align: center;
    font-family: monospace; font-size: 7.5pt; color: #718096;
    white-space: nowrap; vertical-align: middle;
  }
  .edt-table tbody td { height: 30px; }

  /* ── Seance card ── */
  .seance-card {
    border-left: 3px solid #6366f1;
    background: rgba(99,102,241,0.08);
    border-radius: 2px;
    padding: 2px 4px;
  }
  .seance-subject { font-weight: bold; font-size: 7.5pt; color: #1a202c; }
  .seance-teacher { font-size: 7pt; color: #4a5568; }
  .seance-room    { font-size: 6.5pt; color: #718096; }

  .empty-cell { background: #fafafa; }

  /* ── Footer ── */
  .footer-bar {
    margin-top: 4mm; text-align: center;
    font-size: 6.5pt; color: #a0aec0;
    border-top: 1px solid #e2e8f0; padding-top: 2px;
  }
  .watermark {
    position: fixed; top: 60mm; left: 25mm;
    font-size: 38pt; color: rgba(200,0,0,0.07);
    transform: rotate(-20deg); z-index: -1;
    font-weight: bold; letter-spacing: 4px;
  }
</style>
</head>
<body>
<div class="page">

  @if($statut === 'brouillon')
  <div class="watermark">BROUILLON</div>
  @endif

  {{-- Header --}}
  <table class="header-table">
    <tr>
      <td style="width: 60%;">
        <div class="school-name">{{ $etablissement->nom }}</div>
        @if($etablissement->sigle)<div class="school-meta">{{ $etablissement->sigle }}</div>@endif
        <div class="school-meta">{{ $etablissement->adresse }}@if($etablissement->ville), {{ $etablissement->ville }}@endif</div>
      </td>
      <td style="text-align: right; color: #4a5568; font-size: 8pt;">
        Année {{ $anneeActive?->code ?? '—' }}<br>
        Imprimé le {{ \Carbon\Carbon::now()->format('d/m/Y') }}
      </td>
    </tr>
  </table>

  <div class="edt-title {{ $statut === 'brouillon' ? 'badge-brouillon' : '' }}">
    EMPLOI DU TEMPS — {{ strtoupper($classe->libelle) }}
    @if($classe->niveau) · {{ $classe->niveau->libelle }}@endif
    @if($statut === 'brouillon') · BROUILLON @endif
  </div>

  {{-- Grid --}}
  <table class="edt-table">
    <thead>
      <tr>
        <th class="time-col">Horaire</th>
        @foreach($dayNums as $dn)
          <th>{{ $dayNames[$dn] }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach($timeSlots as $slot)
      @php
        $timeKey = $slot->heure_debut . '|' . $slot->heure_fin;
      @endphp
      <tr>
        <td class="time-label">
          {{ substr($slot->heure_debut, 0, 5) }}<br>{{ substr($slot->heure_fin, 0, 5) }}
        </td>
        @foreach($dayNums as $dn)
        @php
          $creneauId = $creneauGrid[$timeKey][$dn] ?? null;
          $seance    = $creneauId ? ($seancesByCreneauId[$creneauId] ?? null) : null;
          $color     = $seance?->matiere?->couleur ?? '#6366f1';
        @endphp
        <td @if(!$seance) class="empty-cell" @endif>
          @if($seance)
          @php
            $hex = ltrim($color, '#');
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
          @endphp
          <div class="seance-card" style="border-left-color: {{ $color }}; background: rgba({{ $r }},{{ $g }},{{ $b }},0.08);">
            <div class="seance-subject" style="color: {{ $color }};">{{ $seance->matiere?->libelle }}</div>
            <div class="seance-teacher">{{ $seance->enseignant?->prenom }} {{ $seance->enseignant?->nom }}</div>
            @if($seance->salle)
            <div class="seance-room">{{ $seance->salle->libelle }}</div>
            @endif
          </div>
          @endif
        </td>
        @endforeach
      </tr>
      @endforeach
    </tbody>
  </table>

  <div class="footer-bar">
    EDT généré le {{ \Carbon\Carbon::now()->format('d/m/Y à H:i') }}
    @if($statut === 'publie') · <strong style="color:#276749;">VERSION PUBLIÉE</strong>@endif
  </div>

</div>
</body>
</html>
