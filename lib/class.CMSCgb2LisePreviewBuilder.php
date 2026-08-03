<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;
class CMSCgb2LisePreviewBuilder
{
    private $data;
    private $options;
    private $article_ids = [];
    private $category_ids = [];
    private $fielddefs = [];
    private $used_fielddef_ids = [];
    private $warnings = [
        'assets' => [],
        'relationships' => [],
        'authors' => [],
        'aliases' => [],
        'fielddefs' => [],
    ];
    public function __construct(array $data, array $options = [])
    {
        $this->data = $data;
        $this->options = array_merge([
            'example_target_instance' => isset($data['example_target_instance']) ? $data['example_target_instance'] : 'New Blog',
            'uploads_path' => dirname(dirname(dirname(__DIR__))) . '/uploads',
            'uploads_url_prefix' => 'uploads',
        ], $options);
    }
    public function build()
    {
        $this->indexSource();
        $field_values_by_field = $this->fieldValuesByFielddef();
        $field_values_by_article = $this->fieldValuesByArticle();
        $article_aliases = $this->buildArticleAliases();
        $field_mappings = $this->buildFieldMappings($field_values_by_field);
        $core_fields = $this->buildCoreFields();
        $asset_plan = $this->buildAssetPlan($field_values_by_article);
        $this->validateRelationships();
        $this->validateFieldValues();
        $this->validateAuthors();

        return [
            'example_target_instance' => $this->options['example_target_instance'],
            'target_directory_key' => self::directoryKey($this->options['example_target_instance']),
            'upload_path_pattern' => $this->uploadPathPattern(),
            'counts' => [
                'articles' => count($this->data['articles']),
                'categories' => count($this->data['categories']),
                'fielddefs' => count($this->data['fielddefs']),
                'used_fielddefs' => count($field_mappings),
                'article_categories' => count($this->data['article_categories']),
                'fieldvals' => count($this->data['fieldvals']),
                'valid_article_categories' => $this->countValidRelationships(),
                'warnings' => $this->countWarnings(),
            ],
            'status_breakdown' => $this->statusBreakdown(),
            'custom_field_type_breakdown' => $this->customFieldTypeBreakdown(),
            'type_mappings' => self::typeMappings(),
            'core_fields' => $core_fields,
            'field_mappings' => $field_mappings,
            'article_aliases' => $article_aliases,
            'asset_plan' => $asset_plan,
            'warnings' => $this->warnings,
            'details' => [
                'articles' => $this->data['articles'],
                'categories' => $this->data['categories'],
                'fielddefs' => $this->data['fielddefs'],
                'article_categories' => $this->data['article_categories'],
                'fieldvals' => $this->data['fieldvals'],
            ],
        ];
    }
    public static function typeMappings()
    {
        return [
            ['cgblog_type' => 'textbox', 'lise_type' => 'TextInput', 'notes' => 'Preserve max length where available.'],
            ['cgblog_type' => 'textarea', 'lise_type' => 'TextArea', 'notes' => 'Preserve WYSIWYG setting.'],
            ['cgblog_type' => 'checkbox', 'lise_type' => 'Checkbox', 'notes' => 'Stored 0 values still count as field usage.'],
            ['cgblog_type' => 'file', 'lise_type' => 'FileUpload', 'notes' => 'Copy uploaded file into the new LISE item directory.'],
            ['cgblog_type' => 'image', 'lise_type' => 'FileUpload', 'notes' => 'Copy uploaded image and enable expected-image mode.'],
            ['cgblog_type' => 'file_select', 'lise_type' => 'CoreFilePicker', 'notes' => 'Preserve selected path; use selected FilePicker profile or default.'],
            ['cgblog_type' => 'image_select', 'lise_type' => 'CoreFilePicker', 'notes' => 'Preserve selected path; use selected image FilePicker profile or default.'],
        ];
    }

    public static function directoryKey($name)
    {
        $name = strtolower($name);
        $name = preg_replace('/^lise\s+/i', '', $name);
        $name = preg_replace('/[^a-z0-9]+/', '', $name);
        return $name !== '' ? $name : 'newblog';
    }
    public static function fieldAlias($name, array &$seen)
    {
        $alias = strtolower(trim($name));
        $alias = preg_replace('/[^a-z0-9]+/', '_', $alias);
        $alias = trim($alias, '_');
        if ($alias === '') {
            $alias = 'field';
        }

        return self::uniqueAlias($alias, $seen, '_');
    }
    public static function itemAlias($value, array &$seen)
    {
        $alias = strtolower(trim($value));
        $alias = preg_replace('/[^a-z0-9]+/', '-', $alias);
        $alias = trim($alias, '-');
        if ($alias === '') {
            $alias = 'item';
        }

        return self::uniqueAlias($alias, $seen, '-');
    }

    private static function uniqueAlias($alias, array &$seen, $separator)
    {
        $base = $alias;
        $suffix = 2;
        while (isset($seen[$alias])) {
            $alias = $base . $separator . $suffix;
            $suffix++;
        }
        $seen[$alias] = true;
        return $alias;
    }

    private function indexSource()
    {
        foreach ($this->data['articles'] as $article) {
            $this->article_ids[(int)$article['cgblog_id']] = true;
        }

        foreach ($this->data['categories'] as $category) {
            $this->category_ids[(int)$category['id']] = true;
        }

        foreach ($this->data['fielddefs'] as $fielddef) {
            $this->fielddefs[(int)$fielddef['id']] = $fielddef;
        }
    }

    private function fieldValuesByFielddef()
    {
        $values = [];
        foreach ($this->data['fieldvals'] as $fieldval) {
            $fielddef_id = (int)$fieldval['fielddef_id'];
            if (!isset($this->fielddefs[$fielddef_id])) {
                continue;
            }
            $values[$fielddef_id][] = $fieldval;
            $this->used_fielddef_ids[$fielddef_id] = true;
        }
        return $values;
    }

    private function fieldValuesByArticle()
    {
        $values = [];
        foreach ($this->data['fieldvals'] as $fieldval) {
            $values[(int)$fieldval['cgblog_id']][] = $fieldval;
        }
        return $values;
    }

    private function buildCoreFields()
    {
        $has_summary = false;
        $has_extra = false;
        $has_author = false;
        foreach ($this->data['articles'] as $article) {
            if (trim((string)$article['summary']) !== '') {
                $has_summary = true;
            }
            if (trim((string)$article['cgblog_extra']) !== '') {
                $has_extra = true;
            }
            if (trim((string)$article['author']) !== '') {
                $has_author = true;
            }
        }

        $fields = [
            ['source' => 'cgblog_title', 'target' => 'LISE item title', 'type' => 'Core', 'created' => true],
            ['source' => 'cgblog_data', 'target' => 'Content', 'type' => 'TextArea', 'created' => true],
            ['source' => 'cgblog_date/start_time/end_time', 'target' => 'LISE item dates', 'type' => 'Core', 'created' => true],
            ['source' => 'status', 'target' => 'LISE active flag', 'type' => 'Core', 'created' => true],
            ['source' => 'url or cgblog_title', 'target' => 'LISE item alias', 'type' => 'Core', 'created' => true],
            ['source' => 'summary', 'target' => 'Summary', 'type' => 'TextArea', 'created' => $has_summary],
            ['source' => 'author', 'target' => 'Author', 'type' => 'TextInput', 'created' => $has_author],
            ['source' => 'cgblog_extra', 'target' => 'Extra', 'type' => 'TextInput', 'created' => $has_extra],
            ['source' => 'add_data', 'target' => 'Not migrated', 'type' => 'Ignored', 'created' => false],
        ];

        return $fields;
    }

    private function buildFieldMappings(array $field_values_by_field)
    {
        $seen = [];
        $mappings = [];

        foreach ($this->data['fielddefs'] as $fielddef) {
            $fielddef_id = (int)$fielddef['id'];
            if (!isset($field_values_by_field[$fielddef_id])) {
                $this->warnings['fielddefs'][] = [
                    'old_id' => $fielddef_id,
                    'message' => 'Field definition has no stored values and will be omitted.',
                ];
                continue;
            }

            $alias = self::fieldAlias($fielddef['name'], $seen);
            $options = $this->fieldOptions($fielddef);
            $mappings[] = [
                'old_id' => $fielddef_id,
                'name' => $fielddef['name'],
                'source_type' => $fielddef['type'],
                'target_type' => $this->targetType($fielddef['type']),
                'target_alias' => $alias,
                'value_count' => count($field_values_by_field[$fielddef_id]),
                'public_ignored' => true,
                'options' => $options,
            ];
        }

        return $mappings;
    }

    private function fieldOptions(array $fielddef)
    {
        $attrs = isset($fielddef['attrs']) && is_array($fielddef['attrs']) ? $fielddef['attrs'] : [];
        $dir = $this->uploadPathPattern();

        switch ($fielddef['type']) {
            case 'textbox':
                return ['max_length' => isset($attrs['max_length']) ? $attrs['max_length'] : 255];
            case 'textarea':
                return ['wysiwyg' => !empty($attrs['textarea_wysiwyg']) ? 1 : 0];
            case 'file':
                return ['allowed' => isset($attrs['file_exts']) ? $attrs['file_exts'] : '', 'image' => 0, 'dir' => $dir];
            case 'image':
                return ['allowed' => isset($attrs['image_exts']) ? $attrs['image_exts'] : '', 'image' => 1, 'dir' => $dir];
            case 'file_select':
                return ['profiles' => 'Selected general FilePicker profile, or default profile'];
            case 'image_select':
                return ['profiles' => 'Selected image FilePicker profile, or default profile'];
            default:
                return [];
        }
    }

    private function targetType($source_type)
    {
        $map = [
            'textbox' => 'TextInput',
            'textarea' => 'TextArea',
            'checkbox' => 'Checkbox',
            'file' => 'FileUpload',
            'image' => 'FileUpload',
            'file_select' => 'CoreFilePicker',
            'image_select' => 'CoreFilePicker',
        ];

        return isset($map[$source_type]) ? $map[$source_type] : 'Unsupported';
    }

    private function buildArticleAliases()
    {
        $seen = [];
        $aliases = [];
        foreach ($this->data['articles'] as $article) {
            $source = trim((string)$article['url']) !== '' ? $article['url'] : $article['cgblog_title'];
            $normalized_base = strtolower(trim($source));
            $normalized_base = preg_replace('/[^a-z0-9]+/', '-', $normalized_base);
            $normalized_base = trim($normalized_base, '-');
            if ($normalized_base === '') {
                $normalized_base = 'item';
            }
            $alias = self::itemAlias($source, $seen);
            if ($alias !== $normalized_base) {
                $this->warnings['aliases'][] = [
                    'old_id' => (int)$article['cgblog_id'],
                    'message' => 'Item alias collided after normalization and was suffixed.',
                    'value' => $alias,
                ];
            }
            $aliases[] = [
                'old_id' => (int)$article['cgblog_id'],
                'title' => $article['cgblog_title'],
                'source' => trim((string)$article['url']) !== '' ? $article['url'] : '[generated from title]',
                'target_alias' => $alias,
                'active' => $article['status'] === 'published' ? 'yes' : 'no',
            ];
        }
        return $aliases;
    }

    private function buildAssetPlan(array $field_values_by_article)
    {
        $plans = [];
        foreach ($field_values_by_article as $article_id => $values) {
            $seen_filenames = [];
            foreach ($values as $fieldval) {
                $fielddef_id = (int)$fieldval['fielddef_id'];
                if (!isset($this->fielddefs[$fielddef_id])) {
                    continue;
                }
                $fielddef = $this->fielddefs[$fielddef_id];
                if ($fielddef['type'] !== 'file' && $fielddef['type'] !== 'image') {
                    continue;
                }

                $filename = basename((string)$fieldval['value']);
                if ($filename === '') {
                    continue;
                }

                $target_filename = $this->uniqueFilename($filename, $seen_filenames);
                $source = 'uploads/cgblog/id' . $article_id . '/' . $filename;
                $target = $this->uploadPathPattern() . '/' . $target_filename;
                $plans[] = [
                    'old_article_id' => $article_id,
                    'field' => $fielddef['name'],
                    'source' => $source,
                    'target' => $target,
                    'action' => 'copy',
                ];

                if (!$this->assetExists($article_id, $filename)) {
                    $this->warnings['assets'][] = [
                        'old_id' => $article_id,
                        'message' => 'Referenced uploaded asset is missing.',
                        'value' => $source,
                    ];
                }
            }
        }
        return $plans;
    }

    private function uniqueFilename($filename, array &$seen)
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename);
        $safe = trim($safe, '-');
        if ($safe === '') {
            $safe = 'file';
        }

        if (!isset($seen[$safe])) {
            $seen[$safe] = true;
            return $safe;
        }

        $info = pathinfo($safe);
        $base = isset($info['filename']) ? $info['filename'] : $safe;
        $ext = isset($info['extension']) && $info['extension'] !== '' ? '.' . $info['extension'] : '';
        $i = 2;
        do {
            $candidate = $base . '-' . $i . $ext;
            $i++;
        } while (isset($seen[$candidate]));

        $seen[$candidate] = true;
        return $candidate;
    }

    private function assetExists($article_id, $filename)
    {
        $path = $this->options['uploads_path'] . '/cgblog/id' . $article_id . '/' . $filename;
        return is_file($path);
    }

    private function validateRelationships()
    {
        foreach ($this->data['article_categories'] as $relationship) {
            $article_id = (int)$relationship['blog_id'];
            $category_id = (int)$relationship['category_id'];
            if (!isset($this->article_ids[$article_id])) {
                $this->warnings['relationships'][] = [
                    'old_id' => $article_id,
                    'message' => 'Category relationship references a missing CGBlog article.',
                    'value' => 'category_id=' . $category_id,
                ];
            }
            if (!isset($this->category_ids[$category_id])) {
                $this->warnings['relationships'][] = [
                    'old_id' => $article_id,
                    'message' => 'Category relationship references a missing CGBlog category.',
                    'value' => 'category_id=' . $category_id,
                ];
            }
        }
    }

    private function validateFieldValues()
    {
        foreach ($this->data['fieldvals'] as $fieldval) {
            $article_id = (int)$fieldval['cgblog_id'];
            $fielddef_id = (int)$fieldval['fielddef_id'];
            if (!isset($this->article_ids[$article_id])) {
                $this->warnings['relationships'][] = [
                    'old_id' => $article_id,
                    'message' => 'Field value references a missing CGBlog article.',
                    'value' => 'fielddef_id=' . $fielddef_id,
                ];
            }
            if (!isset($this->fielddefs[$fielddef_id])) {
                $this->warnings['fielddefs'][] = [
                    'old_id' => $fielddef_id,
                    'message' => 'Field value references a missing CGBlog field definition.',
                    'value' => 'cgblog_id=' . $article_id,
                ];
            }
        }
    }

    private function validateAuthors()
    {
        $users = [];
        foreach ($this->data['cms_users'] as $user) {
            $full_name = trim(trim((string)$user['first_name']) . ' ' . trim((string)$user['last_name']));
            $users[$user['username']] = $full_name !== '' ? $full_name : $user['username'];
        }

        foreach ($this->data['articles'] as $article) {
            $author = trim((string)$article['author']);
            if ($author === '') {
                continue;
            }
            if (!isset($users[$author])) {
                $this->warnings['authors'][] = [
                    'old_id' => (int)$article['cgblog_id'],
                    'message' => 'Author username does not match a CMSMS user; the original CGBlog author value will be preserved.',
                    'value' => $author,
                ];
            }
        }
    }

    private function countValidRelationships()
    {
        $count = 0;
        foreach ($this->data['article_categories'] as $relationship) {
            if (isset($this->article_ids[(int)$relationship['blog_id']]) && isset($this->category_ids[(int)$relationship['category_id']])) {
                $count++;
            }
        }
        return $count;
    }

    private function countWarnings()
    {
        $count = 0;
        foreach ($this->warnings as $items) {
            $count += count($items);
        }
        return $count;
    }

    private function statusBreakdown()
    {
        $counts = [];
        foreach ($this->data['articles'] as $article) {
            $status = trim((string)$article['status']);
            if ($status === '') {
                $status = '[blank]';
            }
            if (!isset($counts[$status])) {
                $counts[$status] = 0;
            }
            $counts[$status]++;
        }
        ksort($counts);
        return $counts;
    }

    private function customFieldTypeBreakdown()
    {
        $counts = [];
        foreach ($this->data['fielddefs'] as $fielddef) {
            $type = trim((string)$fielddef['type']);
            if ($type === '') {
                $type = '[blank]';
            }
            if (!isset($counts[$type])) {
                $counts[$type] = 0;
            }
            $counts[$type]++;
        }
        ksort($counts);
        return $counts;
    }

    private function uploadPathPattern()
    {
        $key = self::directoryKey($this->options['example_target_instance']);
        return $this->options['uploads_url_prefix'] . '/' . $key . '/' . $key . '{lise_item_id}';
    }
}
