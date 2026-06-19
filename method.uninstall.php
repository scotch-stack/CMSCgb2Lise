<?php
if (!defined('CMS_VERSION')) exit;

require_once __DIR__ . '/lib/class.CMSCgb2LiseSchema.php';

CMSCgb2LiseSchema::uninstall();
$this->RemovePermission(CMSCgb2Lise::MANAGE_PERM);

return false;
