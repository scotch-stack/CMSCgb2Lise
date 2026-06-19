<?php
if (!defined('CMS_VERSION')) exit;

require_once __DIR__ . '/lib/class.CMSCgb2LiseSchema.php';

if (isset($oldversion) && version_compare($oldversion, '0.3', '<')) {
    CMSCgb2LiseSchema::install();
}

return true;
