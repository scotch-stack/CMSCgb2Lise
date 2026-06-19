<?php
if (!defined('CMS_VERSION') && php_sapi_name() !== 'cli') exit;

class CMSCgb2LiseAssetCopier
{
    private $uploads_path;

    public function __construct($uploads_path)
    {
        $this->uploads_path = rtrim((string)$uploads_path, '/\\');
    }

    public function assetNamesForArticle(array $fieldvals, array $fielddefs_by_id)
    {
        $names = [];
        $seen = [];

        foreach ($fieldvals as $fieldval) {
            $old_field_id = (int)$fieldval['fielddef_id'];
            if (!isset($fielddefs_by_id[$old_field_id])) {
                continue;
            }

            $source_field = $fielddefs_by_id[$old_field_id];
            if ($source_field['type'] !== 'file' && $source_field['type'] !== 'image') {
                continue;
            }

            $filename = $this->safeFilename($fieldval['value']);
            if ($filename === '') {
                continue;
            }

            if (isset($seen[$filename])) {
                $filename = $this->uniqueFilename($filename, $seen);
            }
            $seen[$filename] = true;
            $names[$old_field_id] = $filename;
        }

        return $names;
    }

    public function copyArticleAssets(array $article, $item, array $preflight, array $fieldvals, array $fielddefs_by_id, array $asset_names, array &$warnings, CMSCgb2LiseImportTracker $tracker)
    {
        $copied = 0;
        foreach ($fieldvals as $fieldval) {
            $old_field_id = (int)$fieldval['fielddef_id'];
            if (!isset($fielddefs_by_id[$old_field_id])) {
                continue;
            }

            $source_field = $fielddefs_by_id[$old_field_id];
            if ($source_field['type'] !== 'file' && $source_field['type'] !== 'image') {
                continue;
            }

            $filename = isset($asset_names[$old_field_id]) ? $asset_names[$old_field_id] : $this->safeFilename($fieldval['value']);
            if ($filename === '') {
                continue;
            }

            $source = $this->uploads_path . '/cgblog/id' . (int)$article['cgblog_id'] . '/' . basename((string)$fieldval['value']);
            $target_dir = $this->uploads_path . '/' . $preflight['directory_key'] . '/' . $preflight['directory_key'] . (int)$item->item_id;
            $target = $target_dir . '/' . $filename;

            if (!is_file($source)) {
                $warning = 'Missing uploaded asset: ' . $source;
                $warnings[] = $warning;
                $tracker->log('warning', $warning, '');
                continue;
            }

            if (!$this->ensureDirectory($target_dir)) {
                $warning = 'Could not create upload directory: ' . $target_dir;
                $warnings[] = $warning;
                $tracker->log('warning', $warning, '');
                continue;
            }

            if (copy($source, $target)) {
                $copied++;
            } else {
                $warning = 'Could not copy uploaded asset to: ' . $target;
                $warnings[] = $warning;
                $tracker->log('warning', $warning, '');
            }
        }

        return $copied;
    }

    public function safeFilename($value)
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', basename((string)$value));
        return trim($safe, '-');
    }

    private function ensureDirectory($path)
    {
        if (is_dir($path)) {
            return is_writable($path);
        }

        return mkdir($path, 0777, true) || is_dir($path);
    }

    private function uniqueFilename($filename, array $seen)
    {
        $info = pathinfo($filename);
        $base = isset($info['filename']) ? $info['filename'] : $filename;
        $ext = isset($info['extension']) && $info['extension'] !== '' ? '.' . $info['extension'] : '';
        $i = 2;
        do {
            $candidate = $base . '-' . $i . $ext;
            $i++;
        } while (isset($seen[$candidate]));

        return $candidate;
    }
}
