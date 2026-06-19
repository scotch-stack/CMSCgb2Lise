<?php
if (php_sapi_name() !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/lib/class.CMSCgb2LiseMockImporter.php';

$cases = [
    'blogbackup' => 'blogbackup',
    'LISEblogbackup' => 'blogbackup',
    '123 Archive' => 'archive',
    '!!!' => 'blogimport',
];

foreach ($cases as $input => $expected) {
    $actual = CMSCgb2LiseMockImporter::sanitizeSuffix($input);
    if ($actual !== $expected) {
        echo 'Unexpected suffix for ' . $input . ': ' . $actual . PHP_EOL;
        exit(1);
    }
}

if (CMSCgb2LiseMockImporter::moduleNameFromInput('blogbackup') !== 'LISEblogbackup') {
    echo 'Unexpected module name for blogbackup.' . PHP_EOL;
    exit(1);
}

echo 'Stage 03 mock import helper check passed.' . PHP_EOL;
