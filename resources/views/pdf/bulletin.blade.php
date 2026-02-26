<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'DejaVu Sans', sans-serif;
    font-size: 9pt;
    color: #1a202c;
    background: #fff;
  }
  .page { padding: 12mm 14mm 10mm 14mm; }

  /* ── Header ── */
  .header-table { width: 100%; border-collapse: collapse; margin-bottom: 6mm; }
  .header-table td { vertical-align: middle; padding: 2px; }
  .logo-cell { width: 22mm; }
  .logo-cell img { width: 20mm; height: 20mm; object-fit: contain; }
  .school-cell { text-align: center; }
  .school-name { font-size: 13pt; font-weight: bold; color: #1a3a5c; letter-spacing: 0.5px; }
  .school-meta { font-size: 8pt; color: #555; margin-top: 2px; }
  .bulletin-title {
    font-size: 11pt; font-weight: bold; text-align: center;
    background: #1a3a5c; color: #fff;
    padding: 4px 10px; border-radius: 4px;
    margin-top: 3mm; margin-bottom: 5mm;
    letter-spacing: 0.5px;
  }
  .badge-annuel { background: #7c3aed; }

  /* ── Identity block ── */
  .identity-table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
  .identity-table td {
    border: 1px solid #cbd5e0; padding: 3px 6px; font-size: 8.5pt;
    vertical-align: top;
  }
  .identity-table .label { font-weight: bold; color: #4a5568; width: 28%; background: #f7fafc; }

  /* ── Stats band ── */
  .stats-table { width: 100%; border-collapse: collapse; margin-bottom: 5mm; }
  .stats-table td {
    border: 1px solid #cbd5e0; padding: 4px 6px;
    text-align: center; width: 25%;
  }
  .stats-table .stat-label { font-size: 7pt; color: #718096; }
  .stats-table .stat-value { font-size: 14pt; font-weight: bold; color: #1a3a5c; }
  .stats-table .stat-sub   { font-size: 7pt; color: #a0aec0; }
  .avg-good  { color: #276749 !important; }
  .avg-ok    { color: #744210 !important; }
  .avg-bad   { color: #9b2335 !important; }

  /* ── Notes table ── */
  .section-title {
    font-size: 9pt; font-weight: bold; color: #1a3a5c;
    border-bottom: 1.5px solid #1a3a5c; padding-bottom: 2px;
    margin-bottom: 3mm; margin-top: 4mm;
  }
  .notes-table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  .notes-table th {
    background: #1a3a5c; color: #fff;
    padding: 4px 5px; font-size: 7.5pt;
    border: 1px solid #1a3a5c; text-align: center;
  }
  .notes-table th.left { text-align: left; }
  .notes-table td {
    border: 1px solid #e2e8f0; padding: 3px 5px;
    font-size: 8pt; vertical-align: middle;
  }
  .notes-table tr:nth-child(even) td { background: #f7fafc; }
  .notes-table .matiere-name { font-weight: bold; }
  .notes-table .coeff { text-align: center; color: #718096; font-size: 7.5pt; }
  .notes-table .note-cell { text-align: center; font-family: monospace; font-size: 8pt; }
  .notes-table .abs  { color: #c53030; font-weight: bold; }
  .notes-table .exc  { color: #975a16; font-weight: bold; }
  .avg-cell {
    text-align: center; font-weight: bold; font-size: 8.5pt;
    border: 1px solid #e2e8f0; padding: 3px 5px;
  }
  .avg-high   { background: #c6f6d5; color: #276749; }
  .avg-mid    { background: #bee3f8; color: #2a4365; }
  .avg-pass   { background: #fefcbf; color: #744210; }
  .avg-fail   { background: #fed7d7; color: #9b2335; }
  .avg-none   { background: #f7fafc; color: #a0aec0; }

  /* ── Annual columns ── */
  .periode-col { text-align: center; font-size: 8pt; color: #2d3748; }
  .annual-avg  { text-align: center; font-weight: bold; font-size: 8.5pt; }

  /* ── Appreciation ── */
  .appre-table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
  .appre-table td { border: 1px solid #cbd5e0; padding: 4px 7px; font-size: 8.5pt; }
  .appre-table .appre-label { font-weight: bold; background: #f7fafc; color: #4a5568; width: 30%; }

  /* ── Decision annuelle ── */
  .decision-box {
    border: 2px solid #7c3aed; border-radius: 4px;
    padding: 5px 8px; margin-bottom: 4mm;
  }
  .decision-title { font-weight: bold; color: #7c3aed; font-size: 9pt; margin-bottom: 3px; }
  .decision-value { font-size: 10pt; font-weight: bold; color: #1a202c; }

  /* ── Signature / QR row ── */
  .footer-table { width: 100%; border-collapse: collapse; margin-top: 5mm; }
  .footer-table td { vertical-align: top; padding: 4px 6px; font-size: 8pt; }
  .sig-block { text-align: center; }
  .sig-label  { font-size: 7.5pt; color: #718096; margin-bottom: 12px; }
  .sig-line   { border-top: 1px solid #4a5568; margin-top: 14px; font-size: 8pt; font-weight: bold; }
  .qr-block   { text-align: right; }
  .qr-block img, .qr-block svg { width: 22mm; height: 22mm; }
  .qr-code    { font-family: monospace; font-size: 7pt; color: #718096; margin-top: 2px; word-break: break-all; }
  .verify-url { font-size: 6.5pt; color: #718096; word-break: break-all; margin-top: 2px; }

  /* ── Watermark for non-locked ── */
  .watermark {
    position: fixed; top: 90mm; left: 20mm;
    font-size: 40pt; color: rgba(200,0,0,0.08);
    transform: rotate(-30deg); z-index: -1;
    font-weight: bold; letter-spacing: 4px;
  }
</style>
</head>
<body>
<div class="page">

  @if($bulletin->statut !== 'verrouille')
  <div class="watermark">BROUILLON</div>
  @endif

  {{-- ── School header ────────────────────────────────────────────────── --}}
  <table class="header-table">
    <tr>
      <td class="logo-cell">
        @if($logoBase64)
          <img src="{{ $logoBase64 }}" alt="Logo">
        @endif
      </td>
      <td class="school-cell">
        <div class="school-name">{{ $etablissement->nom }}</div>
        @if($etablissement->sigle)
          <div class="school-meta">{{ $etablissement->sigle }}</div>
        @endif
        <div class="school-meta">
          {{ $etablissement->adresse }}@if($etablissement->ville), {{ $etablissement->ville }}@endif
        </div>
        @if($etablissement->telephone)
          <div class="school-meta">Tél : {{ $etablissement->telephone }}</div>
        @endif
      </td>
      <td style="width:22mm;"></td>
    </tr>
  </table>

  <div class="bulletin-title {{ $isAnnuel ? 'badge-annuel' : '' }}">
    BULLETIN {{ $isAnnuel ? 'DE FIN D\'ANNÉE' : 'DE NOTES' }}
    – {{ $isAnnuel ? 'BILAN ANNUEL' : strtoupper($bulletin->periode?->libelle ?? '') }}
    – ANNÉE {{ $bulletin->anneeScolaire?->code ?? $bulletin->anneeScolaire?->libelle ?? '' }}
  </div>

  {{-- ── Student identity ──────────────────────────────────────────────── --}}
  <table class="identity-table">
    <tr>
      <td class="label">Élève</td>
      <td>{{ $bulletin->eleve?->prenom }} {{ $bulletin->eleve?->nom }}</td>
      <td class="label">Matricule</td>
      <td>{{ $bulletin->eleve?->matricule ?? '—' }}</td>
    </tr>
    <tr>
      <td class="label">Classe</td>
      <td>{{ $bulletin->classe?->libelle }}</td>
      <td class="label">Niveau</td>
      <td>{{ $bulletin->classe?->niveau?->libelle ?? '—' }}</td>
    </tr>
  </table>

  {{-- ── Stats band ─────────────────────────────────────────────────────── --}}
  @php
    $moy = $bulletin->moyenne_generale !== null ? (float) $bulletin->moyenne_generale : null;
    $avgClass = $moy === null ? 'avg-none' : ($moy >= 16 ? 'avg-good' : ($moy >= 10 ? 'avg-ok' : 'avg-bad'));
  @endphp
  <table class="stats-table">
    <tr>
      <td>
        <div class="stat-label">Moyenne générale</div>
        <div class="stat-value {{ $avgClass }}">
          {{ $moy !== null ? number_format($moy, 2) : '—' }}<span style="font-size:9pt; font-weight:normal; color:#a0aec0;">/20</span>
        </div>
      </td>
      <td>
        <div class="stat-label">Rang</div>
        <div class="stat-value">{{ $bulletin->rang_general ?? '—' }}</div>
        <div class="stat-sub">/ {{ $bulletin->effectif_classe }}</div>
      </td>
      <td>
        <div class="stat-label">Moy. classe</div>
        <div class="stat-value" style="font-size:11pt;">
          {{ $bulletin->moyenne_classe_moy !== null ? number_format((float)$bulletin->moyenne_classe_moy, 2) : '—' }}
        </div>
        @if($bulletin->moyenne_classe_min !== null)
          <div class="stat-sub">
            Min {{ number_format((float)$bulletin->moyenne_classe_min,2) }} – Max {{ number_format((float)$bulletin->moyenne_classe_max,2) }}
          </div>
        @endif
      </td>
      <td>
        <div class="stat-label">Effectif</div>
        <div class="stat-value">{{ $bulletin->effectif_classe }}</div>
      </td>
    </tr>
  </table>

  {{-- ── Notes ──────────────────────────────────────────────────────────── --}}
  <div class="section-title">RÉSULTATS PAR MATIÈRE</div>

  @if(!$isAnnuel)
  {{-- Bulletin périodique --}}
  @php $maxEvals = $lignes->max(fn($l) => count($l['evaluations'])); @endphp
  <table class="notes-table">
    <thead>
      <tr>
        <th class="left" style="width:35%;">Matière</th>
        <th style="width:8%;">Coeff.</th>
        @for($i = 1; $i <= $maxEvals; $i++)
          <th>Éval. {{ $i }}</th>
        @endfor
        <th>Moy./20</th>
      </tr>
    </thead>
    <tbody>
      @forelse($lignes as $ligne)
      @php
        $lmoy = $ligne['moyenne'];
        $lclass = $lmoy === null ? 'avg-none' : ($lmoy >= 16 ? 'avg-high' : ($lmoy >= 12 ? 'avg-mid' : ($lmoy >= 10 ? 'avg-pass' : 'avg-fail')));
      @endphp
      <tr>
        <td class="matiere-name">{{ $ligne['matiere']['libelle'] }}</td>
        <td class="coeff">{{ $ligne['coefficient'] }}</td>
        @for($i = 0; $i < $maxEvals; $i++)
          <td class="note-cell">
            @if(isset($ligne['evaluations'][$i]))
              @php $ev = $ligne['evaluations'][$i]; @endphp
              @if($ev['code_absence'])
                <span class="{{ in_array($ev['code_absence'], ['EXC','NE']) ? 'exc' : 'abs' }}">
                  {{ $ev['code_absence'] }}
                </span>
              @elseif($ev['valeur'] !== null)
                {{ number_format((float)$ev['valeur'], 2) }}/{{ $ev['bareme'] }}
              @else
                —
              @endif
            @else
              <span style="color:#e2e8f0;">—</span>
            @endif
          </td>
        @endfor
        <td class="avg-cell {{ $lclass }}">
          {{ $lmoy !== null ? number_format($lmoy, 2) : '—' }}
        </td>
      </tr>
      @empty
      <tr><td colspan="{{ 3 + $maxEvals }}" style="text-align:center; padding:8px; color:#a0aec0;">Aucune évaluation</td></tr>
      @endforelse
    </tbody>
  </table>

  @else
  {{-- Bulletin annuel --}}
  @php $periodesList = $lignes->first()['periode_moyennes'] ?? []; @endphp
  <table class="notes-table">
    <thead>
      <tr>
        <th class="left" style="width:32%;">Matière</th>
        <th style="width:7%;">Coeff.</th>
        @foreach($periodesList as $pm)
          <th>{{ $pm['periode_libelle'] }}</th>
        @endforeach
        <th>Moy. Ann.</th>
      </tr>
    </thead>
    <tbody>
      @forelse($lignes as $ligne)
      @php
        $amoy = $ligne['moyenne_annuelle'];
        $aclass = $amoy === null ? 'avg-none' : ($amoy >= 16 ? 'avg-high' : ($amoy >= 12 ? 'avg-mid' : ($amoy >= 10 ? 'avg-pass' : 'avg-fail')));
      @endphp
      <tr>
        <td class="matiere-name">{{ $ligne['matiere']['libelle'] }}</td>
        <td class="coeff">{{ $ligne['coefficient'] }}</td>
        @foreach($ligne['periode_moyennes'] as $pm)
          @php
            $pmoy = $pm['moyenne'];
            $pclass = $pmoy === null ? 'avg-none' : ($pmoy >= 16 ? 'avg-high' : ($pmoy >= 12 ? 'avg-mid' : ($pmoy >= 10 ? 'avg-pass' : 'avg-fail')));
          @endphp
          <td class="avg-cell {{ $pclass }}" style="font-weight:normal; font-size:8pt;">
            {{ $pmoy !== null ? number_format($pmoy, 2) : '—' }}
          </td>
        @endforeach
        <td class="avg-cell {{ $aclass }}">
          {{ $amoy !== null ? number_format($amoy, 2) : '—' }}
        </td>
      </tr>
      @empty
      <tr><td colspan="10" style="text-align:center; padding:8px; color:#a0aec0;">Aucune donnée</td></tr>
      @endforelse
    </tbody>
  </table>
  @endif

  {{-- ── Decision annuelle ──────────────────────────────────────────────── --}}
  @if($isAnnuel && $bulletin->decision)
  @php
    $decisionLabels = [
      'admis'          => 'ADMIS(E)',
      'admis_reserves' => 'ADMIS(E) AVEC RÉSERVES',
      'redouble'       => 'REDOUBLE',
      'oriente'        => 'ORIENTÉ(E)',
    ];
  @endphp
  <div class="decision-box">
    <div class="decision-title">DÉCISION DU CONSEIL DE CLASSE</div>
    <div class="decision-value">{{ $decisionLabels[$bulletin->decision->decision] ?? $bulletin->decision->decision }}</div>
    @if($bulletin->decision->mention)
      <div style="margin-top:3px; font-size:8.5pt;">Mention : <strong>{{ $bulletin->decision->mention }}</strong></div>
    @endif
    @if($bulletin->decision->justification)
      <div style="margin-top:3px; font-size:8pt; color:#4a5568;">{{ $bulletin->decision->justification }}</div>
    @endif
  </div>
  @endif

  {{-- ── Appréciations ──────────────────────────────────────────────────── --}}
  @if($bulletin->appreciation_generale || $bulletin->appreciation_direction)
  <div class="section-title">APPRÉCIATIONS</div>
  <table class="appre-table">
    @if($bulletin->appreciation_generale)
    <tr>
      <td class="appre-label">Appréciation générale</td>
      <td>{{ $bulletin->appreciation_generale }}</td>
    </tr>
    @endif
    @if($bulletin->appreciation_direction)
    <tr>
      <td class="appre-label">Mot de la direction</td>
      <td>{{ $bulletin->appreciation_direction }}</td>
    </tr>
    @endif
  </table>
  @endif

  {{-- ── Signatures & QR ────────────────────────────────────────────────── --}}
  <table class="footer-table">
    <tr>
      <td style="width:33%;" class="sig-block">
        <div class="sig-label">Le titulaire de classe</div>
        <div class="sig-line">&nbsp;</div>
      </td>
      <td style="width:33%;" class="sig-block">
        @if($etablissement->signataire_direction)
        <div class="sig-label">{{ $etablissement->signataire_titre ?? 'La Direction' }}</div>
        <div class="sig-line">{{ $etablissement->signataire_direction }}</div>
        @else
        <div class="sig-label">La Direction</div>
        <div class="sig-line">&nbsp;</div>
        @endif
      </td>
      <td style="width:34%;" class="qr-block">
        @if($qrBase64)
          <div style="width:22mm;height:22mm;display:inline-block;">{!! $qrBase64 !!}</div>
          <div class="qr-code">{{ $bulletin->code_verification }}</div>
          <div class="verify-url">Vérifier : {{ $verifyUrl }}</div>
        @endif
      </td>
    </tr>
  </table>

  {{-- ── Page footer ────────────────────────────────────────────────────── --}}
  <div style="margin-top:4mm; text-align:center; font-size:7pt; color:#a0aec0; border-top:1px solid #e2e8f0; padding-top:3px;">
    Document généré le {{ \Carbon\Carbon::parse($bulletin->date_generation)->format('d/m/Y à H:i') }}
    @if($bulletin->statut === 'verrouille') · <strong style="color:#276749;">BULLETIN OFFICIEL VERROUILLÉ</strong> @endif
  </div>

</div>
</body>
</html>
