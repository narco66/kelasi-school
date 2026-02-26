<?php
// Check what @routes blade directive outputs
$gen = new \Tightenco\Ziggy\BladeRouteGenerator();
$output = $gen->generate(false);
// Show first 300 chars to see format
echo substr($output, 0, 500) . "\n";
echo "...\n";
// Check if it sets window.route or just Ziggy
echo "Sets window.route? " . (strpos($output, 'window.route') !== false ? 'YES' : 'NO') . "\n";
echo "Sets Ziggy? " . (strpos($output, 'Ziggy') !== false ? 'YES' : 'NO') . "\n";
