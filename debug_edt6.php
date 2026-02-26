<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Barryvdh\DomPDF\Facade\Pdf;

// Test 1: 8-digit hex color causing issue?
$html1 = '<html><body><table border="1"><tr><td height="40px"><div style="border-left: 3px solid #6366f1; background: #6366f115; padding:4px;">Mathématiques<br/><small>Prof Jean</small></div></td></tr></table></body></html>';
$pdf1 = Pdf::loadHTML($html1)->setPaper('a4');
file_put_contents('C:/Users/HP/Desktop/test1.pdf', $pdf1->output());
echo "Test1 (8-digit hex) PDF size: " . strlen($pdf1->output()) . PHP_EOL;

// Test 2: rgba color (should work)
$html2 = '<html><body><table border="1"><tr><td height="40px"><div style="border-left: 3px solid #6366f1; background: rgba(99,102,241,0.08); padding:4px;">Mathématiques<br/><small>Prof Jean</small></div></td></tr></table></body></html>';
$pdf2 = Pdf::loadHTML($html2)->setPaper('a4');
file_put_contents('C:/Users/HP/Desktop/test2.pdf', $pdf2->output());
echo "Test2 (rgba) PDF size: " . strlen($pdf2->output()) . PHP_EOL;
