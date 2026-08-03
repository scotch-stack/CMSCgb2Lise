<?php
/*
 * CMS CGB 2 LISE
 *
 * Admin-only CMS Made Simple module for migrating CGBlog content into
 * newly created LISE instances.
 *
 * Author: John Scotcher, with AI assistance from ChatGPT Codex
 * Maintainer: John Scotcher, The CMS Made Simple Foundation
 * Copyright: 2026 John Scotcher, The CMS Made Simple Foundation
 * License: MIT
 */
if (!defined('CMS_VERSION')) exit;

use CMSMSExt\XTModule;

class CMSCgb2Lise extends XTModule
{
    const MANAGE_PERM = 'Admin CMSCgb2Lise';

    public function GetName()
    {
        return 'CMSCgb2Lise';
    }

    public function GetFriendlyName()
    {
        return $this->Lang('friendlyname');
    }

    public function GetVersion()
    {
        return '1.0.0';
    }

    public function GetAdminDescription()
    {
        return $this->Lang('moddescription');
    }

    public function GetAdminSection()
    {
        return 'extensions';
    }

    public function HasAdmin()
    {
        return true;
    }

    public function IsPluginModule()
    {
        return false;
    }

    public function IsAdminOnly()
    {
        return true;
    }

    public function VisibleToAdminUser()
    {
        return $this->CheckPermission(self::MANAGE_PERM);
    }

    public function GetDependencies()
    {
        return [
            'CMSMSExt' => '1.5.2',
            'CGBlog' => '1.15.14',
            'LISE' => '1.5.6',
        ];
    }

    public function MinimumCMSVersion()
    {
        return '2.2.9';
    }

    public function GetAuthor()
    {
        return 'John Scotcher, with AI assistance from ChatGPT Codex';
    }

    public function GetAuthorEmail()
    {
        return 'john@cmsmadesimple.org';
    }

    public function InstallPostMessage()
    {
        return $this->Lang('postinstall');
    }

    public function UninstallPostMessage()
    {
        return $this->Lang('postuninstall');
    }

    public function UninstallPreMessage()
    {
        return $this->Lang('uninstall_confirm');
    }

    public function GetHelp()
    {
        $file = __DIR__ . '/docs/help.inc';
        if (is_file($file) && is_readable($file)) {
            return file_get_contents($file);
        }

        return '';
    }

    public function GetChangeLog()
    {
        $file = __DIR__ . '/docs/changelog.inc';
        if (is_file($file) && is_readable($file)) {
            return file_get_contents($file);
        }

        return '';
    }

    protected function _delete_moduleinfoini()
    {
        // Keep moduleinfo.ini available for CMSMS module metadata inspection.
    }
}
