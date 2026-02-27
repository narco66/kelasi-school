<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'DejaVu Sans',sans-serif; font-size:9pt; color:#1a202c; background:#fff; }
  .page { padding:12mm 15mm; }

  /* En-tête */
  .header-table { width:100%; border-collapse:collapse; margin-bottom:6mm; }
  .header-table td { vertical-align:middle; }
  .etab-nom { font-size:13pt; font-weight:bold; color:#1a3a5c; }
  .etab-meta { font-size:8pt; color:#555; margin-top:1px; }
  .doc-ref { text-align:right; font-size:8pt; color:#555; }

  /* Titre */
  .doc-title {
    text-align:center; font-size:14pt; font-weight:bold;
    color:#fff; background:#92400e;
    padding:4px 0; border-radius:3px; margin-bottom:6mm;
    letter-spacing:1px;
  }
  .type-badge {
    display:inline-block; font-size:8pt; font-weight:bold;
    background:#fef3c7; color:#92400e;
    padding:2px 8px; border-radius:2px; margin-bottom:4mm;
  }

  /* Corps */
  .info-table { width:100%; border-collapse:collapse; margin-bottom:5mm; }
  .info-table td { padding:4px 6px; border:1px solid #e2e8f0; font-size:9pt; vertical-align:top; }
  .info-table .label { background:#f8fafc; font-weight:bold; width:35%; color:#4a5568; }
  .info-table .value { color:#1a202c; }

  /* QR + Signature */
  .bottom-table { width:100%; border-collapse:collapse; margin-top:8mm; }
  .bottom-table td { vertical-align:top; padding:4px; }
  .qr-block { text-align:center; }
  .qr-block p { font-size:7pt; color:#718096; margin-top:2px; }
  .sign-block { text-align:center; padding-top:2mm; }
  .sign-block .sign-line { border-top:1px solid #1a202c; width:60%; margin:12mm auto 0; }
  .sign-block p { font-size:8pt; color:#555; margin-top:2px; }
  .sign-name { font-weight:bold; font-size:9pt; }

  /* Pied */
  .footer { margin-top:6mm; text-align:center; font-size:7pt; color:#a0aec0; border-top:1px solid #e2e8f0; padding-top:2px; }
  .numero { font-family:monospace; font-weight:bold; font-size:10pt; color:#92400e; }

  .annule-watermark {
    position:fixed; top:80mm; left:30mm;
    font-size:48pt; color:rgba(200,0,0,0.10);
    transform:rotate(-25deg); font-weight:bold; letter-spacing:4px;
  }
</style>
</head>
<body>
<div class="page">

  @if($document->statut === 'annule')
  <div class="annule-watermark">ANNULÉ</div>
  @endif

  {{-- En-tête --}}
  <table class="header-table">
    <tr>
      <td style="width:70%">
        @if($logoBase64)
          <img src="{{ $logoBase64 }}" style="height:16mm; margin-bottom:2px;" alt="logo">
        @endif
        <div class="etab-nom">{{ $etablissement->nom }}</div>
        @if($etablissement->sigle)<div class="etab-meta">{{ $etablissement->sigle }}</div>@endif
        <div class="etab-meta">{{ $etablissement->adresse }}@if($etablissement->ville), {{ $etablissement->ville }}@endif</div>
        @if($etablissement->telephone)<div class="etab-meta">Tél. {{ $etablissement->telephone }}</div>@endif
      </td>
      <td class="doc-ref">
        <div class="numero">N° {{ $document->numero }}</div>
        <div>Émis le {{ $document->created_at->format('d/m/Y') }}</div>
        @if($document->date_validation)
        <div>Validé le {{ \Carbon\Carbon::parse($document->date_validation)->format('d/m/Y') }}</div>
        @endif
      </td>
    </tr>
  </table>

  <div class="doc-title">BILLET DE MOUVEMENT</div>

  @php
    $billet = $document->billetMouvement;
    $labels = ['sortie' => 'SORTIE DE CLASSE', 'entree' => 'ENTRÉE EN CLASSE', 'retard' => 'RETARD'];
  @endphp

  <div class="type-badge">{{ $labels[$billet->type_mouvement] ?? $billet->type_mouvement }}</div>

  {{-- Informations élève --}}
  <table class="info-table">
    <tr>
      <td class="label">Élève</td>
      <td class="value">{{ $billet->eleve?->prenom }} {{ $billet->eleve?->nom }}</td>
    </tr>
    <tr>
      <td class="label">Matricule</td>
      <td class="value" style="font-family:monospace">{{ $billet->eleve?->matricule ?? '—' }}</td>
    </tr>
    <tr>
      <td class="label">Classe</td>
      <td class="value">{{ $billet->classe?->libelle ?? '—' }}</td>
    </tr>
    <tr>
      <td class="label">Date / Heure départ</td>
      <td class="value">{{ $billet->date_heure_depart ? \Carbon\Carbon::parse($billet->date_heure_depart)->format('d/m/Y à H:i') : '—' }}</td>
    </tr>
    @if($billet->date_heure_retour)
    <tr>
      <td class="label">Retour prévu</td>
      <td class="value">{{ \Carbon\Carbon::parse($billet->date_heure_retour)->format('d/m/Y à H:i') }}</td>
    </tr>
    @endif
    <tr>
      <td class="label">Motif</td>
      <td class="value">{{ $billet->motif }}</td>
    </tr>
    @if($billet->autorise_par)
    <tr>
      <td class="label">Autorisé par</td>
      <td class="value">{{ $billet->autorise_par }}</td>
    </tr>
    @endif
    @if($billet->accompagnant)
    <tr>
      <td class="label">Accompagnant</td>
      <td class="value">{{ $billet->accompagnant }}</td>
    </tr>
    @endif
    <tr>
      <td class="label">Statut</td>
      <td class="value">
        <strong style="color:{{ $document->statut === 'annule' ? '#dc2626' : '#059669' }}">
          {{ $document->statut_label }}
        </strong>
      </td>
    </tr>
  </table>

  {{-- QR code + Signature --}}
  <table class="bottom-table">
    <tr>
      <td style="width:30%">
        @if($qrSvg)
        <div class="qr-block">
          <div style="width:28mm;height:28mm;display:inline-block;">{!! $qrSvg !!}</div>
          <p>Vérifier l'authenticité</p>
        </div>
        @endif
      </td>
      <td style="width:40%; text-align:center; font-size:8pt; color:#555; padding-top:8mm;">
        <p>Ce document est délivré par</p>
        <p><strong>{{ $etablissement->nom }}</strong></p>
        <p style="font-family:monospace; color:#92400e; font-size:8pt;">{{ $document->uid_verification }}</p>
      </td>
      <td style="width:30%">
        <div class="sign-block">
          <div class="sign-line"></div>
          @if($signataire)
            <p class="sign-name">{{ $signataire->nom_affiche }}</p>
            <p>{{ $signataire->fonction_affichee }}</p>
          @elseif($etablissement->signataire_direction)
            <p class="sign-name">{{ $etablissement->signataire_direction }}</p>
            <p>{{ $etablissement->signataire_titre }}</p>
          @else
            <p>Le responsable</p>
          @endif
        </div>
      </td>
    </tr>
  </table>

  <div class="footer">
    Document généré le {{ $imprimeLe }} · {{ $verifyUrl }}
  </div>

</div>
</body>
</html>
