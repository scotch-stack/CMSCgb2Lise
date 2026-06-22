<?php
if (!defined('CMS_VERSION')) exit;

if (!$this->CheckPermission(CMSCgb2Lise::MANAGE_PERM)) {
    return;
}

require_once __DIR__ . '/lib/class.CMSCgb2LiseMockData.php';
require_once __DIR__ . '/lib/class.CMSCgb2LiseCGBlogSource.php';
require_once __DIR__ . '/lib/class.CMSCgb2LisePreviewBuilder.php';
require_once __DIR__ . '/lib/class.CMSCgb2LiseMockImporter.php';

$smarty = cmsms()->GetSmarty();

if (isset($params['live_clear_output'])) {
    $this->Redirect($id, 'defaultadmin', $returnid, []);
}

$dependencies = [];
foreach ($this->GetDependencies() as $module_name => $minimum_version) {
    $module = cms_utils::get_module($module_name);
    $installed = is_object($module);
    $version = $installed ? $module->GetVersion() : '';
    $ok = $installed && version_compare($version, $minimum_version, '>=');

    $dependencies[] = [
        'name' => $module_name,
        'minimum_version' => $minimum_version,
        'installed_version' => $version,
        'installed' => $installed,
        'ok' => $ok,
        'status' => $ok ? $this->Lang('status_ready') : $this->Lang('status_missing'),
    ];
}

$mock_data = CMSCgb2LiseMockData::load(__DIR__ . '/data/mock_cgblog_data.php');
$preview_builder = new CMSCgb2LisePreviewBuilder($mock_data, [
    'uploads_path' => dirname(dirname(__DIR__)) . '/uploads',
]);
$mock_preview = $preview_builder->build();
$mock_importer = new CMSCgb2LiseMockImporter($this, $mock_data, $mock_preview, [
    'uploads_path' => dirname(dirname(__DIR__)) . '/uploads',
]);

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

$target_name = isset($params['target_name']) ? $params['target_name'] : 'blogimport';
$target_friendly_name = isset($params['target_friendly_name']) ? $params['target_friendly_name'] : 'Imported Blog';
$mock_import_preflight = null;
$mock_import_result = null;
$mock_import_errors = [];
$mock_import_notice = '';

if (!empty($params['mock_import_done'])) {
    $target_module = isset($params['target_module']) ? $params['target_module'] : '';
    $mock_import_notice = $target_module !== ''
        ? $this->Lang('mock_import_success') . ' ' . $target_module
        : $this->Lang('mock_import_success_generic');
}

if (isset($params['mock_preflight']) || isset($params['mock_import'])) {
    $mock_import_preflight = $mock_importer->preflight($target_name, $target_friendly_name);
    if (!$mock_import_preflight['ok']) {
        $mock_import_errors = $mock_import_preflight['errors'];
    }
}

if (isset($params['mock_import']) && empty($mock_import_errors)) {
    $mock_import_result = $mock_importer->run($target_name, $target_friendly_name);
    if (!$mock_import_result['ok']) {
        $mock_import_errors = $mock_import_result['errors'];
    } else {
        $this->Redirect($id, 'defaultadmin', $returnid, [
            'active_tab' => 'mockimporttab',
            'mock_import_done' => 1,
            'target_module' => $mock_import_result['summary']['target_module'],
        ]);
    }
}

$live_target_name = isset($params['live_target_name']) ? $params['live_target_name'] : 'liveblogimport';
$live_target_friendly_name = isset($params['live_target_friendly_name']) ? $params['live_target_friendly_name'] : 'Imported CGBlog';
$live_import_preflight = null;
$live_import_result = null;
$live_import_errors = $live_source_errors;
$live_import_notice = '';
$live_completed_summary = null;
$live_importer = null;

if ($live_data && $live_preview) {
    $live_importer = new CMSCgb2LiseMockImporter($this, $live_data, $live_preview, [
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

$mock_import_jobs = [];
try {
    $mock_import_jobs = $mock_importer->latestJobs(10);
} catch (Exception $e) {
    $mock_import_jobs = [];
}

$live_import_jobs = [];
foreach ($mock_import_jobs as $job) {
    if (isset($job['source']) && $job['source'] === 'live_cgblog') {
        $live_import_jobs[] = $job;
    }
}

if (!empty($params['live_import_done']) && !empty($mock_import_jobs)) {
    $target_module = isset($params['target_module']) ? $params['target_module'] : '';
    foreach ($mock_import_jobs as $job) {
        if ($target_module !== '' && $job['target_module'] !== $target_module) {
            continue;
        }
        if (!empty($job['summary'])) {
            $summary = unserialize($job['summary']);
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
    'dependencies' => $dependencies,
    'stage_title' => $this->Lang('stage_title'),
    'stage_message' => $this->Lang('stage_message'),
    'mock_preview' => $mock_preview,
    'live_preview' => $live_preview,
    'live_source_status' => $live_source_status,
    'live_source_errors' => $live_source_errors,
    'mock_import_errors' => $mock_import_errors,
    'mock_import_notice' => $mock_import_notice,
    'mock_import_preflight' => $mock_import_preflight,
    'mock_import_result' => $mock_import_result,
    'mock_import_jobs' => $mock_import_jobs,
    'mock_import_startform' => $this->CreateFormStart($id, 'defaultadmin', $returnid, 'post'),
    'mock_import_endform' => $this->CreateFormEnd(),
    'mock_import_hidden_tab' => $this->CreateInputHidden($id, 'active_tab', 'mockimporttab'),
    'input_target_name' => $this->CreateInputText($id, 'target_name', $target_name, 40, 80),
    'input_target_friendly_name' => $this->CreateInputText($id, 'target_friendly_name', $target_friendly_name, 40, 120),
    'submit_mock_preflight' => $this->CreateInputSubmit($id, 'mock_preflight', $this->Lang('mock_import_preflight')),
    'submit_mock_import' => $this->CreateInputSubmit($id, 'mock_import', $this->Lang('mock_import_run')),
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
