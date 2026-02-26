<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Barryvdh\DomPDF\Facade\Pdf;

// Simple test: does any simple table render?
$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
table { width:100%; border-collapse:collapse; }
th,td { border:1px solid #000; padding:4px; }
.card { background:#eef; padding:4px; border-left:3px solid #3333ff; }
</style></head><body>
<table>
<thead><tr><th>Horaire</th><th>Lundi</th><th>Mardi</th></tr></thead>
<tbody>
<tr>
  <td>07h30-08h20</td>
  <td><div class="card"><strong>Mathématiques</strong><br>Prof Jean</div></td>
  <td></td>
</tr>
</tbody>
</table>
</body></html>';

$pdf = Pdf::loadHTML($html)->setPaper('a4','landscape')
    ->setOption('defaultFont','DejaVu Sans')
    ->setOption('isHtml5ParserEnabled',true);
$output = $pdf->output();
echo "PDF size: " . strlen($output) . " bytes" . PHP_EOL;
file_put_contents('C:/Users/HP/Desktop/simple_table.pdf', $output);
