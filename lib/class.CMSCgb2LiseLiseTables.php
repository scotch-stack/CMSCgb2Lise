<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;

class CMSCgb2LiseLiseTables
{
    public static function itemCategories($target)
    {
        $alias = (string)$target->_GetModuleAlias();
        if (!preg_match('/^[A-Za-z0-9_]+$/', $alias)) {
            throw new RuntimeException('Unsafe LISE module alias for table lookup: ' . $alias);
        }

        return cms_db_prefix() . 'module_' . $alias . '_item_categories';
    }
}
