<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;

class CMSCgb2LiseSchema
{
    public static function install()
    {
        $db = cmsms()->GetDb();
        $dict = NewDataDictionary($db);
        $taboptarray = ['mysql' => 'Engine=InnoDB'];

        $prefix = cms_db_prefix();

        $tables = [
            $prefix . 'module_cmscgb2lise_jobs' => '
                job_id I KEY AUTO,
                source C(50),
                target_module C(160),
                target_friendly_name C(255),
                status C(30),
                created_date DT,
                completed_date DT,
                summary X
            ',
            $prefix . 'module_cmscgb2lise_field_map' => '
                map_id I KEY AUTO,
                job_id I,
                old_fielddef_id I,
                source_name C(255),
                source_type C(50),
                target_fielddef_id I,
                target_alias C(255),
                target_type C(50)
            ',
            $prefix . 'module_cmscgb2lise_category_map' => '
                map_id I KEY AUTO,
                job_id I,
                old_category_id I,
                source_name C(255),
                target_category_id I,
                target_alias C(255)
            ',
            $prefix . 'module_cmscgb2lise_item_map' => '
                map_id I KEY AUTO,
                job_id I,
                old_cgblog_id I,
                source_title C(255),
                target_item_id I,
                target_alias C(255)
            ',
            $prefix . 'module_cmscgb2lise_log' => '
                log_id I KEY AUTO,
                job_id I,
                level C(20),
                message X,
                context X,
                created_date DT
            ',
        ];

        foreach ($tables as $table => $fields) {
            $sqlarray = $dict->CreateTableSQL($table, $fields, $taboptarray);
            $dict->ExecuteSQLArray($sqlarray);
        }
    }

    public static function uninstall()
    {
        $db = cmsms()->GetDb();
        $dict = NewDataDictionary($db);
        $prefix = cms_db_prefix();

        $tables = [
            'module_cmscgb2lise_log',
            'module_cmscgb2lise_item_map',
            'module_cmscgb2lise_category_map',
            'module_cmscgb2lise_field_map',
            'module_cmscgb2lise_jobs',
        ];

        foreach ($tables as $table) {
            $sqlarray = $dict->DropTableSQL($prefix . $table);
            $dict->ExecuteSQLArray($sqlarray);
        }
    }
}
