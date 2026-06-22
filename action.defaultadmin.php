<?php
if (!defined('CMS_VERSION')) exit;

if (!$this->CheckPermission(CMSCgb2Lise::MANAGE_PERM)) {
    return;
}

require_once __DIR__ . '/lib/class.CMSCgb2LiseCGBlogSource.php';
require_once __DIR__ . '/lib/class.CMSCgb2LisePreviewBuilder.php';
require_once __DIR__ . '/lib/class.CMSCgb2LiseImporter.php';

$smarty = cmsms()->GetSmarty();

if (isset($params['live_clear_output'])) {
    $this->Redirect($id, 'defaultadmin', $returnid, []);
}

$live_data = null;
$live_preview = null;
$live_source_status = [];
$live_source_errors = [];
$live_source = new CMSCgb2LiseCGBlogSource();
$live_source_status = $live_source->tableStatus();
try {
    $live_data = $live_source->load();
    $live_preview_builder = new CMSCgb2LisePreviewBuilder($live_data, [
        'example_target_instance' => 'Live CGBlog Import',
        'uploads_path' => dirname(dirname(__DIR__)) . '/uploads',
    ]);
    $live_preview = $live_preview_builder->build();
} catch (Exception $e) {
    $live_source_errors[] = $e->getMessage();
}

$live_target_name = isset($params['live_target_name']) ? $params['live_target_name'] : 'cmsmsblog';
$live_target_friendly_name = isset($params['live_target_friendly_name']) ? $params['live_target_friendly_name'] : 'CMSMS Blog';
$live_import_preflight = null;
$live_import_result = null;
$live_import_errors = $live_source_errors;
$live_import_notice = '';
$live_completed_summary = null;
$live_importer = null;

if ($live_data && $live_preview) {
    $live_importer = new CMSCgb2LiseImporter($this, $live_data, $live_preview, [
        'uploads_path' => dirname(dirname(__DIR__)) . '/uploads',
        'source' => 'live_cgblog',
        'source_label' => 'Live CGBlog',
        'target_description' => 'Imported live CGBlog content.',
    ]);
}

if (!empty($params['live_import_done'])) {
    $target_module = isset($params['target_module']) ? $params['target_module'] : '';
    $live_import_notice = $target_module !== ''
        ? $this->Lang('live_import_success') . ' ' . $target_module
        : $this->Lang('live_import_success_generic');
}

if ($live_importer && (isset($params['live_preflight']) || isset($params['live_import']))) {
    $live_import_preflight = $live_importer->preflight($live_target_name, $live_target_friendly_name);
    if (!$live_import_preflight['ok']) {
        $live_import_errors = array_merge($live_import_errors, $live_import_preflight['errors']);
    }
}

if ($live_importer && isset($params['live_import']) && empty($live_import_errors)) {
    $live_import_result = $live_importer->run($live_target_name, $live_target_friendly_name);
    if (!$live_import_result['ok']) {
        $live_import_errors = array_merge($live_import_errors, $live_import_result['errors']);
    } else {
        $this->Redirect($id, 'defaultadmin', $returnid, [
            'active_tab' => 'liveimporttab',
            'live_import_done' => 1,
            'target_module' => $live_import_result['summary']['target_module'],
        ]);
    }
}

$live_import_jobs = [];
try {
    if ($live_importer) {
        $live_import_jobs = $live_importer->latestJobs(10);
    }
} catch (Exception $e) {
    $live_import_jobs = [];
}

if (!empty($params['live_import_done']) && !empty($live_import_jobs)) {
    $target_module = isset($params['target_module']) ? $params['target_module'] : '';
    foreach ($live_import_jobs as $job) {
        if ($target_module !== '' && $job['target_module'] !== $target_module) {
            continue;
        }
        if (!empty($job['summary'])) {
            $summary = unserialize($job['summary'], ['allowed_classes' => false]);
            if (is_array($summary)) {
                $live_completed_summary = $summary;
            }
        }
        break;
    }
}

$smarty->assign([
    'mod' => $this,
    'module_name' => $this->GetName(),
    'friendly_name' => $this->GetFriendlyName(),
    'version' => $this->GetVersion(),
    'live_preview' => $live_preview,
    'live_source_status' => $live_source_status,
    'live_source_errors' => $live_source_errors,
    'live_import_errors' => $live_import_errors,
    'live_import_notice' => $live_import_notice,
    'live_import_preflight' => $live_import_preflight,
    'live_import_result' => $live_import_result,
    'live_import_jobs' => $live_import_jobs,
    'live_import_startform' => $this->CreateFormStart($id, 'defaultadmin', $returnid, 'post'),
    'live_import_endform' => $this->CreateFormEnd(),
    'live_import_hidden_tab' => $this->CreateInputHidden($id, 'active_tab', 'liveimporttab'),
    'input_live_target_name' => $this->CreateInputText($id, 'live_target_name', $live_target_name, 40, 80),
    'input_live_target_friendly_name' => $this->CreateInputText($id, 'live_target_friendly_name', $live_target_friendly_name, 40, 120),
    'submit_live_preflight' => $this->CreateInputSubmit($id, 'live_preflight', $this->Lang('live_import_preflight')),
    'submit_live_import' => $this->CreateInputSubmit($id, 'live_import', $this->Lang('live_import_run')),
    'submit_live_clear_output' => $this->CreateInputSubmit($id, 'live_clear_output', $this->Lang('clear_current_output')),
    'live_completed_summary' => $live_completed_summary,
]);

echo $this->ProcessTemplate('admin_live_import.tpl');
