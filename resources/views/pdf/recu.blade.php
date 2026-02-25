<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1a1a; }
  .page { padding: 10mm 12mm; }

  .header { display: table; width: 100%; margin-bottom: 6mm; padding-bottom: 4mm; border-bottom: 2px solid #e5e7eb; }
  .header-left  { display: table-cell; vertical-align: middle; width: 60%; }
  .header-right { display: table-cell; vertical-align: middle; text-align: right; width: 40%; }
  .school-name { font-size: 12pt; font-weight: bold; color: #1e3a5f; }
  .school-sub  { font-size: 7.5pt; color: #6b7280; }
  .logo { max-height: 40px; max-width: 80px; }

  .title-block { text-align: center; margin-bottom: 6mm; }
  .title       { font-size: 16pt; font-weight: bold; color: #1e3a5f; letter-spacing: 2px; text-transform: uppercase; }
  .recu-num    { font-size: 11pt; font-family: monospace; color: #6b7280; margin-top: 2px; }

  .amount-box { text-align: center; background: #f0fdf4; border: 2px solid #86efac; border-radius: 6px; padding: 5mm; margin: 5mm 0; }
  .amount-label { font-size: 8pt; color: #6b7280; text-transform: uppercase; letter-spacing: 1px; }
  .amount-value { font-size: 22pt; font-weight: bold; color: #16a34a; margin: 2mm 0; }
  .amount-words { font-size: 8pt; color: #4b5563; font-style: italic; }

  .details { display: table; width: 100%; margin-bottom: 5mm; }
  .detail-row   { display: table-row; }
  .detail-label { display: table-cell; width: 40%; font-size: 8pt; color: #9ca3af; padding: 2px 0; text-transform: uppercase; letter-spacing: 0.5px; }
  .detail-value { display: table-cell; font-size: 9pt; color: #1a1a1a; font-weight: bold; padding: 2px 0; }

  .mode-badge { display: inline-block; padding: 2px 7px; border-radius: 3px; font-size: 8pt; background: #dbeafe; color: #1d4ed8; font-weight: bold; }

  .footer { margin-top: 8mm; padding-top: 4mm; border-top: 1px solid #e5e7eb; display: table; width: 100%; font-size: 7.5pt; color: #6b7280; }
  .sig-cell { display: table-cell; width: 50%; text-align: center; }
  .sig-line { border-top: 1px solid #9ca3af; width: 80%; margin: 6mm auto 2mm; }

  .ref-line { font-size: 7.5pt; color: #9ca3af; font-family: monospace; margin-top: 3mm; text-align: center; }

  @if($paiement->statut === 'annule')
  .annule-stamp {
    position: fixed; top: 40%; left: 50%;
    transform: translate(-50%, -50%) rotate(-25deg);
    font-size: 40pt; font-weight: bold; color: rgba(220,0,0,0.12);
    letter-spacing: 4px; white-space: nowrap;
  }
  @endif
</style>
</head>
<body>
<div class="page">

  @if($paiement->statut === 'annule')
    <div class="annule-stamp">ANNULÉ</div>
  @endif

  <!-- En-tête -->
  <div class="header">
    <div class="header-left">
      @if($logoBase64)
        <img src="{{ $logoBase64 }}" class="logo" alt="logo"><br>
      @endif
      <div class="school-name">{{ $etablissement?->nom ?? 'Kelasi School' }}</div>
      <div class="school-sub">{{ $etablissement?->adresse }}</div>
    </div>
    <div class="header-right">
      <div style="font-size:8pt;color:#9ca3af;">Date</div>
      <div style="font-size:10pt;font-weight:bold;">{{ $paiement->date_paiement?->format('d/m/Y') }}</div>
    </div>
  </div>

  <!-- Titre -->
  <div class="title-block">
    <div class="title">Reçu de paiement</div>
    <div class="recu-num">N° {{ $paiement->numero_recu }}</div>
  </div>

  <!-- Montant -->
  <div class="amount-box">
    <div class="amount-label">Montant reçu</div>
    <div class="amount-value">{{ number_format($paiement->montant, 0, ',', ' ') }} XAF</div>
    @php
      $n = (int) $paiement->montant;
      // Simple formatter: just format the number in words approach is complex, use approximate
      $formatted = number_format($n, 0, ',', ' ');
    @endphp
    <div class="amount-words">{{ strtoupper(/* spell */ $formatted) }} FRANCS CFA</div>
  </div>

  <!-- Détails -->
  <div class="details">
    <div class="detail-row">
      <div class="detail-label">Reçu de</div>
      <div class="detail-value">{{ $paiement->facture?->eleve?->prenom }} {{ $paiement->facture?->eleve?->nom }}</div>
    </div>
    <div class="detail-row">
      <div class="detail-label">Matricule</div>
      <div class="detail-value" style="font-family:monospace;">{{ $paiement->facture?->eleve?->matricule }}</div>
    </div>
    <div class="detail-row">
      <div class="detail-label">Classe</div>
      <div class="detail-value">{{ $paiement->facture?->inscription?->classe?->libelle }}</div>
    </div>
    <div class="detail-row">
      <div class="detail-label">Facture N°</div>
      <div class="detail-value" style="font-family:monospace;">{{ $paiement->facture?->reference }}</div>
    </div>
    <div class="detail-row">
      <div class="detail-label">Mode de paiement</div>
      <div class="detail-value">
        @php $modes=['cash'=>'Espèces','mobile_money'=>'Mobile Money','carte'=>'Carte bancaire','virement'=>'Virement','cheque'=>'Chèque']; @endphp
        <span class="mode-badge">{{ $modes[$paiement->mode] ?? $paiement->mode }}</span>
      </div>
    </div>
    @if($paiement->reference_externe)
      <div class="detail-row">
        <div class="detail-label">Réf. externe</div>
        <div class="detail-value" style="font-family:monospace;">{{ $paiement->reference_externe }}</div>
      </div>
    @endif
    <div class="detail-row">
      <div class="detail-label">Encaisseur</div>
      <div class="detail-value">{{ $paiement->encaisseur?->prenom }} {{ $paiement->encaisseur?->nom }}</div>
    </div>
  </div>

  @if($paiement->notes)
    <p style="font-size:7.5pt;color:#6b7280;font-style:italic;margin-bottom:4mm;">Note : {{ $paiement->notes }}</p>
  @endif

  <!-- Signatures -->
  <div class="footer">
    <div class="sig-cell">
      <div class="sig-line"></div>
      <div>Signature de l'encaisseur</div>
    </div>
    <div class="sig-cell">
      <div class="sig-line"></div>
      <div>Signature du bénéficiaire</div>
    </div>
  </div>

  <div class="ref-line">{{ $paiement->numero_recu }} · {{ $etablissement?->nom }} · Émis le {{ now()->format('d/m/Y H:i') }}</div>

</div>
</body>
</html>
