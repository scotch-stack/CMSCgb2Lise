<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;

class CMSCgb2LiseCGBlogSource
{
    private $db;
    private $prefix;

    public function __construct($db = null)
    {
        $this->db = $db ? $db : cmsms()->GetDb();
        $this->prefix = cms_db_prefix();
    }

    public function isAvailable()
    {
        foreach ($this->requiredTables() as $table) {
            if (!$this->tableExists($this->prefix . $table)) {
                return false;
            }
        }

        return true;
    }

    public function load()
    {
        if (!$this->isAvailable()) {
            throw new RuntimeException('One or more CGBlog source tables are missing.');
        }

        return [
            'example_target_instance' => 'Live CGBlog Import',
            'cms_users' => $this->loadCmsUsers(),
            'fielddefs' => $this->loadFielddefs(),
            'categories' => $this->loadCategories(),
            'articles' => $this->loadArticles(),
            'article_categories' => $this->loadArticleCategories(),
            'fieldvals' => $this->loadFieldvals(),
        ];
    }

    public function tableStatus()
    {
        $status = [];
        foreach ($this->requiredTables() as $table) {
            $full = $this->prefix . $table;
            $status[] = [
                'name' => $full,
                'exists' => $this->tableExists($full),
            ];
        }

        return $status;
    }

    private function loadCmsUsers()
    {
        $rows = $this->db->GetArray('SELECT username, first_name, last_name FROM ' . $this->table('users') . ' ORDER BY username');
        return is_array($rows) ? $rows : [];
    }

    private function loadFielddefs()
    {
        $rows = $this->db->GetArray('SELECT * FROM ' . $this->table('module_cgblog_fielddefs') . ' ORDER BY item_order, id');
        $out = [];
        if (!is_array($rows)) {
            return $out;
        }

        foreach ($rows as $row) {
            $attrs = $this->decodeAttrs(isset($row['attrs']) ? $row['attrs'] : '');
            $out[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'alias' => $this->aliasFromName($row['name']),
                'type' => (string)$row['type'],
                'public' => (int)$row['public'],
                'item_order' => (int)$row['item_order'],
                'attrs' => $attrs,
            ];
        }

        return $out;
    }

    private function loadCategories()
    {
        $rows = $this->db->GetArray('SELECT * FROM ' . $this->table('module_cgblog_categories') . ' ORDER BY hierarchy, item_order, id');
        $out = [];
        if (!is_array($rows)) {
            return $out;
        }

        foreach ($rows as $row) {
            $out[] = [
                'id' => (int)$row['id'],
                'name' => (string)$row['name'],
                'parent_id' => isset($row['parent_id']) && (int)$row['parent_id'] > 0 ? (int)$row['parent_id'] : null,
                'item_order' => (int)$row['item_order'],
                'hierarchy' => (string)$row['hierarchy'],
                'long_name' => (string)$row['long_name'],
                'description' => (string)$row['description'],
            ];
        }

        return $out;
    }

    private function loadArticles()
    {
        $rows = $this->db->GetArray('SELECT * FROM ' . $this->table('module_cgblog') . ' ORDER BY cgblog_date DESC, cgblog_id DESC');
        $out = [];
        if (!is_array($rows)) {
            return $out;
        }

        foreach ($rows as $row) {
            $out[] = [
                'cgblog_id' => (int)$row['cgblog_id'],
                'cgblog_title' => (string)$row['cgblog_title'],
                'cgblog_data' => (string)$row['cgblog_data'],
                'summary' => (string)$row['summary'],
                'status' => (string)$row['status'],
                'cgblog_date' => $this->dateValue($row['cgblog_date']),
                'start_time' => $this->dateValue($row['start_time']),
                'end_time' => $this->dateValue($row['end_time']),
                'author' => (string)$row['author'],
                'cgblog_extra' => (string)$row['cgblog_extra'],
                'url' => (string)$row['url'],
                'add_data' => isset($row['add_data']) ? (string)$row['add_data'] : '',
            ];
        }

        return $out;
    }

    private function loadArticleCategories()
    {
        $rows = $this->db->GetArray('SELECT blog_id, category_id FROM ' . $this->table('module_cgblog_blog_categories') . ' ORDER BY blog_id, category_id');
        return is_array($rows) ? $rows : [];
    }

    private function loadFieldvals()
    {
        $rows = $this->db->GetArray('SELECT cgblog_id, fielddef_id, value FROM ' . $this->table('module_cgblog_fieldvals') . ' ORDER BY cgblog_id, fielddef_id');
        return is_array($rows) ? $rows : [];
    }

    private function requiredTables()
    {
        return [
            'module_cgblog',
            'module_cgblog_categories',
            'module_cgblog_blog_categories',
            'module_cgblog_fielddefs',
            'module_cgblog_fieldvals',
        ];
    }

    private function allowedTables()
    {
        $tables = $this->requiredTables();
        $tables[] = 'users';
        return $tables;
    }

    private function table($name)
    {
        if (!in_array($name, $this->allowedTables(), true)) {
            throw new RuntimeException('Invalid CGBlog source table requested.');
        }

        $table = $this->prefix . $name;
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            throw new RuntimeException('Invalid CGBlog source table name.');
        }

        return $table;
    }

    private function tableExists($table)
    {
        $query = 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?';
        return (int)$this->db->GetOne($query, [$table]) > 0;
    }

    private function decodeAttrs($value)
    {
        if (!is_string($value) || trim($value) === '') {
            return [];
        }

        set_error_handler(function () {
            return true;
        });
        $attrs = unserialize($value, ['allowed_classes' => false]);
        restore_error_handler();

        return is_array($attrs) ? $attrs : [];
    }

    private function aliasFromName($name)
    {
        $alias = strtolower(trim((string)$name));
        $alias = preg_replace('/[^a-z0-9]+/', '_', $alias);
        $alias = trim($alias, '_');
        return $alias !== '' ? $alias : 'field';
    }

    private function dateValue($value)
    {
        $value = trim((string)$value);
        return $value !== '' ? $value : null;
    }
}
