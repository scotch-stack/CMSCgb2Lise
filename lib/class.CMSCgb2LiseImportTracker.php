<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;

class CMSCgb2LiseImportTracker
{
    private $job_id = null;

    public function hasJob()
    {
        return $this->job_id !== null;
    }

    public function createJob(array $preflight)
    {
        $db = cmsms()->GetDb();
        $query = 'INSERT INTO ' . cms_db_prefix() . 'module_cmscgb2lise_jobs
                  (source, target_module, target_friendly_name, status, created_date, summary)
                  VALUES (?, ?, ?, ?, NOW(), ?)';
        $source = isset($preflight['source']) ? $preflight['source'] : 'live_cgblog';
        $db->Execute($query, [$source, $preflight['module_name'], $preflight['friendly_name'], 'running', '']);
        $this->job_id = $db->Insert_ID();
    }

    public function completeJob($status, array $summary)
    {
        $db = cmsms()->GetDb();
        $query = 'UPDATE ' . cms_db_prefix() . 'module_cmscgb2lise_jobs
                  SET status = ?, completed_date = NOW(), summary = ?
                  WHERE job_id = ?';
        $db->Execute($query, [$status, serialize($summary), $this->job_id]);
    }

    public function log($level, $message, $context)
    {
        if (!$this->job_id) {
            return;
        }

        $db = cmsms()->GetDb();
        $query = 'INSERT INTO ' . cms_db_prefix() . 'module_cmscgb2lise_log
                  (job_id, level, message, context, created_date)
                  VALUES (?, ?, ?, ?, NOW())';
        $db->Execute($query, [$this->job_id, $level, $message, $context]);
    }

    public function insertFieldMap(array $source, $fielddef, $type)
    {
        $db = cmsms()->GetDb();
        $query = 'INSERT INTO ' . cms_db_prefix() . 'module_cmscgb2lise_field_map
                  (job_id, old_fielddef_id, source_name, source_type, target_fielddef_id, target_alias, target_type)
                  VALUES (?, ?, ?, ?, ?, ?, ?)';
        $db->Execute($query, [$this->job_id, $source['old_id'], $source['name'], $source['source_type'], $fielddef->GetId(), $fielddef->GetAlias(), $type]);
    }

    public function insertCategoryMap(array $source, $category)
    {
        $db = cmsms()->GetDb();
        $query = 'INSERT INTO ' . cms_db_prefix() . 'module_cmscgb2lise_category_map
                  (job_id, old_category_id, source_name, target_category_id, target_alias)
                  VALUES (?, ?, ?, ?, ?)';
        $db->Execute($query, [$this->job_id, $source['id'], $source['name'], $category->category_id, $category->alias]);
    }

    public function insertItemMap(array $article, $item)
    {
        $db = cmsms()->GetDb();
        $query = 'INSERT INTO ' . cms_db_prefix() . 'module_cmscgb2lise_item_map
                  (job_id, old_cgblog_id, source_title, target_item_id, target_alias)
                  VALUES (?, ?, ?, ?, ?)';
        $db->Execute($query, [$this->job_id, $article['cgblog_id'], $article['cgblog_title'], $item->item_id, $item->alias]);
    }
}
