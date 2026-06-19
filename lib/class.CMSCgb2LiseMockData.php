<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;

class CMSCgb2LiseMockData
{
    public static function load($file = null)
    {
        if ($file === null) {
            $file = dirname(__DIR__) . '/data/mock_cgblog_data.php';
        }

        if (!is_file($file) || !is_readable($file)) {
            throw new RuntimeException('Mock CGBlog data file is not readable: ' . $file);
        }

        $data = include $file;
        if (!is_array($data)) {
            throw new RuntimeException('Mock CGBlog data file must return an array.');
        }

        return $data;
    }
}
