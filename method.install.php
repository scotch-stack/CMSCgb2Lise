<?php
if (!defined('CMS_VERSION')) exit;

require_once __DIR__ . '/lib/class.CMSCgb2LiseSchema.php';

$this->CreatePermission(CMSCgb2Lise::MANAGE_PERM, $this->Lang('perm_admin'));
CMSCgb2LiseSchema::install();

return false;
