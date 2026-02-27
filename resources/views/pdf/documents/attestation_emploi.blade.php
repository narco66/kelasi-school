<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'DejaVu Sans',sans-serif; font-size:10pt; color:#1a202c; background:#fff; }
  .page { padding:15mm 18mm; }

  .header-table { width:100%; border-collapse:collapse; margin-bottom:8mm; }
  .header-table td { vertical-align:middle; }
  .etab-nom { font-size:13pt; font-weight:bold; color:#1a3a5c; }
  .etab-meta { font-size:8pt; color:#555; margin-top:1px; }

  .titre-principal {
    text-align:center; font-size:15pt; font-weight:bold;
    color:#1a3a5c; text-transform:uppercase;
    border-top:2px solid #1a3a5c; border-bottom:2px solid #1a3a5c;
    padding:6px 0; margin-bottom:10mm; letter-spacing:2px;
  }

  .corps { font-size:11pt; line-height:1.8; text-align:justify; margin-bottom:8mm; }
  .nom-enseignant { font-weight:bold; font-size:12pt; text-transform:uppercase; }
  .highlight { font-weight:bold; }

  .signature-block { margin-top:12mm; text-align:right; }
  .ville-date { margin-bottom:8mm; font-size:9pt; color:#555; }
  .signature-line { border-top:1px solid #1a202c; width:55mm; margin-left:auto; margin-top:14mm; }
  .signature-nom { font-weight:bold; text-align:center; width:55mm; margin-left:auto; font-size:9pt; }
  .signature-titre { text-align:center; width:55mm; margin-left:auto; font-size:8pt; color:#555; }

  .qr-footer { margin-top:10mm; border-top:1px solid #e2e8f0; padding-top:3mm; }
  .qr-footer-table { width:100%; border-collapse:collapse; }
  .footer-text { font-size:7pt; color:#a0aec0; }
  .numero-doc { font-family:monospace; font-weight:bold; font-size:9pt; color:#1a3a5c; }
  .uid-doc { font-family:monospace; font-size:7pt; color:#718096; }

  .annule-watermark {
    position:fixed; top:80mm; left:20mm;
    font-size:55pt; color:rgba(200,0,0,0.08);
    transform:rotate(-20deg); font-weight:bold; letter-spacing:6px;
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
      <td style="width:25%">
        @if($logoBase64)
          <img src="{{ $logoBase64 }}" style="height:20mm;" alt="logo">
        @endif
      </td>
      <td style="width:50%; text-align:center;">
        <div class="etab-nom">{{ $etablissement->nom }}</div>
        @if($etablissement->sigle)<div class="etab-meta">{{ $etablissement->sigle }}</div>@endif
        <div class="etab-meta">{{ $etablissement->adresse }}@if($etablissement->ville), {{ $etablissement->ville }}@endif</div>
        @if($etablissement->telephone)<div class="etab-meta">Tél. {{ $etablissement->telephone }}</div>@endif
        @if($etablissement->email)<div class="etab-meta">{{ $etablissement->email }}</div>@endif
      </td>
      <td style="width:25%; text-align:right; font-size:8pt; color:#555;">
        <div class="numero-doc">N° {{ $document->numero }}</div>
        <div>Le {{ now()->format('d/m/Y') }}</div>
      </td>
    </tr>
  </table>

  <div class="titre-principal">Attestation d'emploi</div>

  @php
    $ae = $document->attestationEmploi;
    $ens = $ae?->enseignant;
    $sexe = $ens?->sexe ?? 'M';
    $le_la = $sexe === 'F' ? 'la nommée' : 'le nommé';
    $employe = $sexe === 'F' ? 'employée' : 'employé';
    $enseignantSexe = $sexe === 'F' ? 'Enseignante' : 'Enseignant';
  @endphp

  {{-- Corps --}}
  <div class="corps">
    <p>
      Nous soussignés,
      @if($signataire)
        <span class="highlight">{{ $signataire->nom_affiche }}</span>,
        <span class="highlight">{{ $signataire->fonction_affichee }}</span>
      @elseif($etablissement->signataire_direction)
        <span class="highlight">{{ $etablissement->signataire_direction }}</span>,
        <span class="highlight">{{ $etablissement->signataire_titre ?? 'Directeur' }}</span>
      @else
        le Directeur de l'établissement
      @endif
      de <span class="highlight">{{ $etablissement->nom }}</span>,
      certifions que :
    </p>

    <p style="margin-top:6mm; text-indent:15mm;">
      {{ $le_la }} <span class="nom-enseignant">{{ $ens?->prenom }} {{ $ens?->nom }}</span>,
      @if($ens?->matricule)
        matricule <span class="highlight">{{ $ens->matricule }}</span>,
      @endif
      est bien {{ $employe }} dans notre établissement en qualité de
      <span class="highlight">{{ $ae?->fonction ?? $enseignantSexe }}</span>
      @if($ae?->discipline)
        , spécialité <span class="highlight">{{ $ae->discipline }}</span>
      @endif
      @if($ae?->type_contrat)
        , sous contrat de type <span class="highlight">{{ $ae->type_contrat }}</span>
      @endif
      .
    </p>

    @if($ae?->periode_debut || $ae?->periode_fin)
    <p style="margin-top:4mm; text-indent:15mm;">
      @if($ae->periode_debut && $ae->periode_fin)
        La période d'emploi couvre du
        <span class="highlight">{{ $ae->periode_debut->format('d/m/Y') }}</span>
        au <span class="highlight">{{ $ae->periode_fin->format('d/m/Y') }}</span>.
      @elseif($ae->periode_debut)
        En poste depuis le <span class="highlight">{{ $ae->periode_debut->format('d/m/Y') }}</span>.
      @endif
    </p>
    @endif

    <p style="margin-top:6mm; text-indent:15mm;">
      La présente attestation est délivrée à l'intéressé{{ $sexe === 'F' ? 'e' : '' }}
      pour servir et valoir ce que de droit.
    </p>
  </div>

  {{-- Signature --}}
  <div class="signature-block">
    <div class="ville-date">
      Fait à {{ $etablissement->ville ?? $etablissement->adresse }},
      le {{ now()->format('d/m/Y') }}
    </div>
    @if($signataire)
      <div class="signature-nom">{{ $signataire->nom_affiche }}</div>
      <div class="signature-titre">{{ $signataire->fonction_affichee }}</div>
    @elseif($etablissement->signataire_direction)
      <div class="signature-nom">{{ $etablissement->signataire_direction }}</div>
      <div class="signature-titre">{{ $etablissement->signataire_titre ?? 'Directeur' }}</div>
    @endif
    <div class="signature-line"></div>
  </div>

  {{-- QR + UID --}}
  <div class="qr-footer">
    <table class="qr-footer-table">
      <tr>
        <td style="width:28mm">
          @if($qrSvg)
          <div style="width:24mm;height:24mm;display:inline-block;">{!! $qrSvg !!}</div>
          @endif
        </td>
        <td>
          <div class="footer-text">
            Vérifiez l'authenticité de ce document sur : <strong>{{ $verifyUrl }}</strong><br>
            Identifiant unique : <span class="uid-doc">{{ $document->uid_verification }}</span><br>
            Imprimé le {{ $imprimeLe }}
          </div>
        </td>
        <td style="text-align:right">
          <div class="footer-text">Document N° <strong>{{ $document->numero }}</strong></div>
        </td>
      </tr>
    </table>
  </div>

</div>
</body>
</html>
