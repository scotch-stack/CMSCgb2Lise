<?php
define('CMS_VERSION', 'cli-stage02');

$root = dirname(__DIR__);
require_once $root . '/lib/class.CMSCgb2LiseMockData.php';
require_once $root . '/lib/class.CMSCgb2LisePreviewBuilder.php';

$data = CMSCgb2LiseMockData::load($root . '/data/mock_cgblog_data.php');
$builder = new CMSCgb2LisePreviewBuilder($data, [
    'uploads_path' => dirname(dirname($root)) . '/uploads',
]);
$preview = $builder->build();

$expected = [
    'articles' => 10,
    'categories' => 7,
    'fielddefs' => 9,
    'used_fielddefs' => 8,
    'article_categories' => 13,
    'fieldvals' => 27,
    'valid_article_categories' => 11,
];

foreach ($expected as $key => $value) {
    if ($preview['counts'][$key] !== $value) {
        fwrite(STDERR, "Expected {$key}={$value}, got {$preview['counts'][$key]}\n");
        exit(1);
    }
}

if ($preview['target_directory_key'] !== 'newblog') {
    fwrite(STDERR, "Unexpected target directory key: {$preview['target_directory_key']}\n");
    exit(1);
}

if ($preview['upload_path_pattern'] !== 'uploads/newblog/newblog{lise_item_id}') {
    fwrite(STDERR, "Unexpected upload path pattern: {$preview['upload_path_pattern']}\n");
    exit(1);
}

if ($preview['counts']['warnings'] < 1) {
    fwrite(STDERR, "Expected validation warnings for edge cases.\n");
    exit(1);
}

echo "Stage 02 mock preview check passed.\n";
