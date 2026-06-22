<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;

require_once __DIR__ . '/class.CMSCgb2LiseAssetCopier.php';
require_once __DIR__ . '/class.CMSCgb2LiseImportTracker.php';
require_once __DIR__ . '/class.CMSCgb2LiseLiseTables.php';

class CMSCgb2LiseMockImporter
{
    private $module;
    private $data;
    private $preview;
    private $uploads_path;
    private $source;
    private $source_label;
    private $target_description;
    private $asset_copier;
    private $tracker;
    private $field_map = [];
    private $category_map = [];
    private $type_map = [
        'textbox' => 'TextInput',
        'textarea' => 'TextArea',
        'checkbox' => 'Checkbox',
        'file' => 'FileUpload',
        'image' => 'FileUpload',
        'file_select' => 'CoreFilePicker',
        'image_select' => 'CoreFilePicker',
    ];

    public function __construct(CMSCgb2Lise $module, array $data, array $preview, array $options = [])
    {
        $this->module = $module;
        $this->data = $data;
        $this->preview = $preview;
        $this->uploads_path = isset($options['uploads_path']) ? $options['uploads_path'] : dirname(dirname(dirname(__DIR__))) . '/uploads';
        $this->source = isset($options['source']) ? $options['source'] : 'mock';
        $this->source_label = isset($options['source_label']) ? $options['source_label'] : 'Mock';
        $this->target_description = isset($options['target_description']) ? $options['target_description'] : 'Imported mock CGBlog content.';
        $this->asset_copier = new CMSCgb2LiseAssetCopier($this->uploads_path);
        $this->tracker = new CMSCgb2LiseImportTracker();
    }

    public static function sanitizeSuffix($name)
    {
        $name = trim((string)$name);
        $name = preg_replace('/^lise/i', '', $name);
        $name = strtolower($name);
        $name = preg_replace('/[^a-z]+/', '', $name);

        return $name !== '' ? $name : 'blogimport';
    }

    public static function moduleNameFromInput($name)
    {
        return 'LISE' . self::sanitizeSuffix($name);
    }

    public function preflight($target_name, $friendly_name)
    {
        $this->ensureLiseClasses();

        $suffix = self::sanitizeSuffix($target_name);
        $module_name = 'LISE' . $suffix;
        $friendly_name = trim((string)$friendly_name);
        if ($friendly_name === '') {
            $friendly_name = $target_name;
        }

        $errors = [];
        if (trim((string)$target_name) === '') {
            $errors[] = $this->module->Lang('mock_import_error_empty_target');
        }

        if (!preg_match('/^[a-z]+$/', trim((string)$target_name))) {
            $errors[] = $this->module->Lang('mock_import_error_invalid_target');
        }

        if ($this->targetExists($module_name)) {
            $errors[] = $this->module->Lang('mock_import_error_target_exists') . ' ' . $module_name;
        }

        foreach (['LISEFielddefOperations', 'LISECategoryOperations', 'LISEItemOperations', 'LISEDuplicator'] as $class) {
            if (!class_exists($class)) {
                $errors[] = $this->module->Lang('mock_import_error_lise_class') . ' ' . $class;
            }
        }

        return [
            'suffix' => $suffix,
            'source' => $this->source,
            'module_name' => $module_name,
            'friendly_name' => $friendly_name,
            'directory_key' => CMSCgb2LisePreviewBuilder::directoryKey($suffix),
            'errors' => $errors,
            'ok' => count($errors) === 0,
            'counts' => $this->preview['counts'],
        ];
    }

    public function run($target_name, $friendly_name)
    {
        $preflight = $this->preflight($target_name, $friendly_name);
        if (!$preflight['ok']) {
            return [
                'ok' => false,
                'errors' => $preflight['errors'],
                'preflight' => $preflight,
            ];
        }

        try {
            $this->tracker->createJob($preflight);
            $this->tracker->log('info', $this->source_label . ' import job started.', $preflight['module_name']);

            $target = $this->createTargetInstance($preflight);
            $field_result = $this->createFielddefs($target, $preflight);
            $category_result = $this->createCategories($target);
            $item_result = $this->createItems($target, $preflight);

            $summary = [
                'target_module' => $preflight['module_name'],
                'target_friendly_name' => $preflight['friendly_name'],
                'fielddefs_created' => $field_result['created'],
                'categories_created' => $category_result['created'],
                'items_imported' => $item_result['created'],
                'assets_copied' => $item_result['assets_copied'],
                'warnings' => $item_result['warnings'],
            ];

            $this->tracker->completeJob('completed', $summary);
            $this->tracker->log('info', $this->source_label . ' import job completed.', serialize($summary));

            return [
                'ok' => true,
                'errors' => [],
                'preflight' => $preflight,
                'summary' => $summary,
            ];
        } catch (Exception $e) {
            if ($this->tracker->hasJob()) {
                $this->tracker->log('error', $e->getMessage(), '');
                $this->tracker->completeJob('failed', ['error' => $e->getMessage()]);
            }

            return [
                'ok' => false,
                'errors' => [$e->getMessage()],
                'preflight' => $preflight,
            ];
        }
    }

    public function latestJobs($limit = 10)
    {
        $db = cmsms()->GetDb();
        $query = 'SELECT * FROM ' . cms_db_prefix() . 'module_cmscgb2lise_jobs ORDER BY job_id DESC';
        $rows = $db->SelectLimit($query, $limit);
        $jobs = [];

        while ($rows && !$rows->EOF) {
            $jobs[] = $rows->fields;
            $rows->MoveNext();
        }

        if ($rows) {
            $rows->Close();
        }

        return $jobs;
    }

    private function targetExists($module_name)
    {
        if (is_object(cms_utils::get_module($module_name))) {
            return true;
        }

        $path = dirname(dirname(__DIR__)) . '/' . $module_name;
        return is_dir($path);
    }

    private function ensureLiseClasses()
    {
        $lise_path = dirname(dirname(__DIR__)) . '/LISE';
        $files = [
            '/lib/class.LISEDuplicator.php',
            '/lib/class.LISEFielddefBase.php',
            '/lib/class.LISEFielddefArray.php',
            '/lib/class.LISEEventHandlerBase.php',
            '/lib/class.LISEFielddefOperations.php',
            '/lib/class.LISECategoryOperations.php',
            '/lib/class.LISEItemOperations.php',
            '/lib/class.LISECategory.php',
            '/lib/class.LISEItem.php',
        ];

        foreach ($files as $file) {
            $path = $lise_path . $file;
            if (is_file($path)) {
                require_once $path;
            }
        }
    }

    private function createTargetInstance(array $preflight)
    {
        $duplicator = new LISEDuplicator($preflight['suffix']);
        $module_name = $duplicator->Run();
        clearstatcache();

        $modops = ModuleOperations::get_instance();
        $modops->InstallModule($module_name);

        $target = cms_utils::get_module($module_name);
        if (!is_object($target)) {
            throw new RuntimeException('The new LISE instance could not be loaded after install: ' . $module_name);
        }

        // LISE instances read these exact preference keys, so they intentionally use LISE's names.
        $target->SetPreference('friendlyname', $preflight['friendly_name']);
        $target->SetPreference('adminsection', 'content');
        $target->SetPreference('moddescription', $this->target_description);
        $target->SetPreference('hide_alias', 0);
        $target->SetPreference('hide_slug', 0);
        $target->SetPreference('hide_time_control', 0);
        $target->SetPreference('separate_settings', 0);
        if (method_exists($target, 'SetMode')) {
            $target->SetMode(LISE::MODE_LIST);
        }
        $this->clearCmsCachesForNewModule();

        $this->tracker->log('info', 'Created and installed LISE instance.', $module_name);
        return $target;
    }

    private function clearCmsCachesForNewModule()
    {
        cmsms()->clear_cached_files(-1);
    }

    private function createFielddefs($target, array $preflight)
    {
        $created = 0;
        $seen = [];

        $core_fields = [
            ['old_id' => 0, 'name' => 'Content', 'alias' => 'cgblog_content', 'source_type' => 'core', 'target_type' => 'TextArea', 'options' => ['wysiwyg' => 1, 'search_index' => 1]],
            ['old_id' => 0, 'name' => 'Summary', 'alias' => 'cgblog_summary', 'source_type' => 'core', 'target_type' => 'TextArea', 'options' => ['wysiwyg' => 1, 'search_index' => 1]],
            ['old_id' => 0, 'name' => 'Author', 'alias' => 'cgblog_author', 'source_type' => 'core', 'target_type' => 'TextInput', 'options' => ['max_length' => 255, 'search_index' => 1]],
            ['old_id' => 0, 'name' => 'Post Date', 'alias' => 'cgblog_postdate', 'source_type' => 'core', 'target_type' => 'TextInput', 'options' => ['max_length' => 50]],
            ['old_id' => 0, 'name' => 'Extra', 'alias' => 'cgblog_extra', 'source_type' => 'core', 'target_type' => 'TextInput', 'options' => ['max_length' => 255]],
            ['old_id' => 0, 'name' => 'Categories', 'alias' => 'cgblog_categories', 'source_type' => 'core', 'target_type' => 'Categories', 'options' => ['subtype' => 'MultiSelect']],
        ];

        foreach ($core_fields as $field) {
            $this->saveFielddef($target, $field, $preflight);
            $created++;
        }

        foreach ($this->preview['field_mappings'] as $mapping) {
            $field = [
                'old_id' => (int)$mapping['old_id'],
                'name' => $mapping['name'],
                'alias' => CMSCgb2LisePreviewBuilder::fieldAlias($mapping['name'], $seen),
                'source_type' => $mapping['source_type'],
                'target_type' => isset($this->type_map[$mapping['source_type']]) ? $this->type_map[$mapping['source_type']] : 'TextInput',
                'options' => $this->fieldOptions($mapping, $preflight),
            ];

            $this->saveFielddef($target, $field, $preflight);
            $created++;
        }

        $this->tracker->log('info', 'Created LISE field definitions.', (string)$created);
        return ['created' => $created];
    }

    private function saveFielddef($target, array $field, array $preflight)
    {
        $type = $field['target_type'];
        $fielddef = LISEFielddefOperations::LoadFielddefByType($type, $target);
        if (!is_object($fielddef)) {
            $this->tracker->log('warning', 'Falling back to TextInput for unavailable LISE field type.', $type);
            $type = 'TextInput';
            $fielddef = LISEFielddefOperations::LoadFielddefByType($type, $target);
        }

        if (!is_object($fielddef)) {
            throw new RuntimeException('Unable to load LISE field definition type: ' . $type);
        }

        $fielddef->SetName($field['name']);
        $fielddef->SetAlias($field['alias']);
        $fielddef->SetDesc('Imported from CGBlog ' . $field['source_type'] . ' field.');
        $fielddef->SetRequired(0);
        foreach ($field['options'] as $key => $value) {
            $fielddef->SetOptionValue($key, $value);
        }

        LISEFielddefOperations::Save($target, $fielddef);
        $this->field_map[$field['alias']] = $fielddef;

        if ($field['old_id'] > 0) {
            $this->tracker->insertFieldMap($field, $fielddef, $type);
        }
    }

    private function fieldOptions(array $mapping, array $preflight)
    {
        $options = [];
        switch ($mapping['source_type']) {
            case 'textbox':
                $options['max_length'] = isset($mapping['options']['max_length']) ? $mapping['options']['max_length'] : 255;
                $options['search_index'] = 1;
                break;
            case 'textarea':
                $options['wysiwyg'] = isset($mapping['options']['wysiwyg']) ? $mapping['options']['wysiwyg'] : 0;
                $options['search_index'] = 1;
                break;
            case 'file':
            case 'image':
                $options['dir'] = $preflight['directory_key'] . '/' . $preflight['directory_key'] . '{$item_id}';
                $options['allowed'] = isset($mapping['options']['allowed']) ? $mapping['options']['allowed'] : '';
                $options['image'] = $mapping['source_type'] === 'image' ? 1 : 0;
                break;
            case 'file_select':
            case 'image_select':
                $options['profile'] = '';
                break;
        }

        return $options;
    }

    private function createCategories($target)
    {
        $created = 0;
        $categories = $this->data['categories'];
        usort($categories, function ($a, $b) {
            return substr_count($a['hierarchy'], '.') - substr_count($b['hierarchy'], '.');
        });

        foreach ($categories as $source) {
            $category = $target->InitiateCategory();
            $category->name = $source['name'];
            $category->description = $source['description'];
            $category->alias = munge_string_to_url($source['name'], true);
            $category->active = 1;
            $category->parent_id = -1;

            if (!empty($source['parent_id']) && isset($this->category_map[(int)$source['parent_id']])) {
                $category->parent_id = $this->category_map[(int)$source['parent_id']];
            }

            $target->SaveCategory($category);
            $this->category_map[(int)$source['id']] = (int)$category->category_id;
            $this->tracker->insertCategoryMap($source, $category);
            $created++;
        }

        $this->tracker->log('info', 'Created LISE categories.', (string)$created);
        return ['created' => $created];
    }

    private function createItems($target, array $preflight)
    {
        $created = 0;
        $assets_copied = 0;
        $warnings = [];
        $seen_aliases = [];
        $fieldvals = $this->fieldValuesByArticle();
        $article_categories = $this->categoriesByArticle();
        $fielddefs_by_id = $this->fielddefsById();

        foreach ($this->data['articles'] as $article) {
            $item = $target->InitiateItem();
            $article_fieldvals = isset($fieldvals[(int)$article['cgblog_id']]) ? $fieldvals[(int)$article['cgblog_id']] : [];
            $asset_names = $this->asset_copier->assetNamesForArticle($article_fieldvals, $fielddefs_by_id);
            $item->title = $article['cgblog_title'];
            $item->alias = CMSCgb2LisePreviewBuilder::itemAlias($article['url'] !== '' ? $article['url'] : $article['cgblog_title'], $seen_aliases);
            $item->active = $article['status'] === 'published' ? 1 : 0;
            $item->start_time = $article['start_time'];
            $item->end_time = $article['end_time'];
            $item->url = $article['url'] !== '' ? $article['url'] : null;

            $this->setFieldValue($item, 'cgblog_content', $article['cgblog_data']);
            $this->setFieldValue($item, 'cgblog_summary', $article['summary']);
            $this->setFieldValue($item, 'cgblog_author', $this->authorName($article['author']));
            $this->setFieldValue($item, 'cgblog_postdate', $article['cgblog_date']);
            $this->setFieldValue($item, 'cgblog_extra', $article['cgblog_extra']);

            $new_category_ids = [];
            if (isset($article_categories[(int)$article['cgblog_id']])) {
                foreach ($article_categories[(int)$article['cgblog_id']] as $old_category_id) {
                    if (isset($this->category_map[$old_category_id])) {
                        $new_category_ids[] = $this->category_map[$old_category_id];
                    }
                }
            }
            $this->setFieldValue($item, 'cgblog_categories', implode(',', $new_category_ids));

            if (isset($fieldvals[(int)$article['cgblog_id']])) {
                foreach ($fieldvals[(int)$article['cgblog_id']] as $fieldval) {
                    $old_field_id = (int)$fieldval['fielddef_id'];
                    if (!isset($fielddefs_by_id[$old_field_id])) {
                        continue;
                    }

                    $source_field = $fielddefs_by_id[$old_field_id];
                    $alias = $this->targetAliasForOldField($old_field_id);
                    if ($alias === null) {
                        continue;
                    }

                    $value = $fieldval['value'];
                    if ($source_field['type'] === 'file' || $source_field['type'] === 'image') {
                        $value = isset($asset_names[$old_field_id]) ? $asset_names[$old_field_id] : $this->asset_copier->safeFilename($value);
                    }

                    $this->setFieldValue($item, $alias, $value);
                }
            }

            $target->SaveItem($item);
            $this->removeEmptyCategoryMarker($target, $item);
            $assets_copied += $this->asset_copier->copyArticleAssets($article, $item, $preflight, $article_fieldvals, $fielddefs_by_id, $asset_names, $warnings, $this->tracker);
            $this->tracker->insertItemMap($article, $item);
            $created++;
        }

        $this->tracker->log('info', 'Imported LISE items.', (string)$created);
        return ['created' => $created, 'assets_copied' => $assets_copied, 'warnings' => $warnings];
    }

    private function setFieldValue($item, $alias, $value)
    {
        if (isset($item->fielddefs[$alias])) {
            $item->fielddefs[$alias]->SetValue($value);
        }
    }

    private function targetAliasForOldField($old_field_id)
    {
        foreach ($this->preview['field_mappings'] as $mapping) {
            if ((int)$mapping['old_id'] === (int)$old_field_id) {
                return $mapping['target_alias'];
            }
        }

        return null;
    }

    private function authorName($username)
    {
        $username = trim((string)$username);
        if ($username === '') {
            return '';
        }

        foreach ($this->data['cms_users'] as $user) {
            if ($user['username'] === $username) {
                $full = trim(trim((string)$user['first_name']) . ' ' . trim((string)$user['last_name']));
                return $full !== '' ? $full : $username;
            }
        }

        return '';
    }

    private function fieldValuesByArticle()
    {
        $values = [];
        foreach ($this->data['fieldvals'] as $fieldval) {
            $values[(int)$fieldval['cgblog_id']][] = $fieldval;
        }
        return $values;
    }

    private function categoriesByArticle()
    {
        $values = [];
        foreach ($this->data['article_categories'] as $relationship) {
            $values[(int)$relationship['blog_id']][] = (int)$relationship['category_id'];
        }
        return $values;
    }

    private function fielddefsById()
    {
        $values = [];
        foreach ($this->data['fielddefs'] as $fielddef) {
            $values[(int)$fielddef['id']] = $fielddef;
        }
        return $values;
    }

    private function removeEmptyCategoryMarker($target, $item)
    {
        $db = cmsms()->GetDb();
        $query = 'DELETE FROM ' . CMSCgb2LiseLiseTables::itemCategories($target) . ' WHERE item_id = ? AND category_id = ?';
        $db->Execute($query, [(int)$item->item_id, -1]);
    }
}
