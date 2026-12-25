<?php

namespace Wexample\SymfonyHelpers\Helper;

use FilesystemIterator;

use function is_dir;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Wexample\Helpers\Helper\FileHelper as PhpHelpersFileHelper;
use Wexample\Helpers\Helper\TextHelper;
use Wexample\PhpFile\Helper\FileSizeHelper;

class FileHelper
{
    final public const PATTERN_GLOB = 'glob';

    final public const PATH_VAR = 'var/';

    final public const EXTENSION_SEPARATOR = '.';
    final public const FOLDER_SEPARATOR = '/';

    final public const ENCODING_UTF8 = 'UTF-8';
    final public const ENCODING_ISO_8859_1 = 'ISO-8859-1';
    final public const ENCODING_ISO_8859_15 = 'ISO-8859-15';
    final public const ENCODING_WINDOWS_1252 = 'Windows-1252';
    final public const ENCODING_ASCII = 'ASCII';

    final public const FILE_EXTENSION_CSV = 'csv';
    final public const FILE_EXTENSION_PDF = 'pdf';
    final public const FILE_EXTENSION_PHP = 'php';
    final public const FILE_EXTENSION_YML = 'yml';
    final public const FILE_EXTENSION_VUE = 'vue';
    final public const FILE_EXTENSION_SVG = 'svg';
    final public const FILE_EXTENSION_TXT = 'txt';
    final public const FILE_EXTENSION_XLSX = 'xlsx';

    final public const SUFFIX_AGGREGATED = 'agg';

    public static function createFileIfMissingAndGetJson(
        string $path,
        string $content = '{}',
        bool $associative = false
    ): array {
        $content = FileHelper::createFileIfMissingAndGetContent($path, $content);

        return json_decode(
            $content,
            $associative
        ) ?? [];
    }

    public static function createFileIfMissingAndGetContent(
        string $path,
        ?string $content = null,
    ): string {
        FileHelper::createFileIfMissing($path, $content);

        return file_get_contents($path);
    }

    public static function createFileIfMissing(
        string $path,
        ?string $content = null
    ): void {
        FileHelper::createDirIfMissing(dirname($path));

        if (! file_exists($path)) {
            if (! is_null($content)) {
                file_put_contents($path, $content);
            } else {
                touch($path);
            }
        }
    }

    public static function createDirIfMissing(string $path): void
    {
        if (! file_exists($path)) {
            mkdir(
                $path,
                0755,
                true
            );
        }
    }

    public static function deleteFileIfExists(string $path): void
    {
        if (is_file($path)) {
            unlink($path);
        }
    }

    public static function deleteRecursive(string $path): void
    {
        if (static::isCriticalPath($path)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $path,
                FilesystemIterator::SKIP_DOTS
            ),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $info) {
            // A link is removed itself, where it lies: resolved, it is what
            // it points at, outside the tree, that would be deleted.
            $method = ($info->isDir() && ! $info->isLink() ? 'rmdir' : 'unlink');
            $method($info->getPathname());
        }
    }

    public static function isCriticalPath(string $path): bool
    {
        return '' === $path
            || '/' === $path
            || ! is_dir($path);
    }

    public static function removeExtension(
        string $path,
        ?string $extension = null
    ): string {
        if (is_null($extension)) {
            $extension = pathinfo($path)['extension'] ?? null;

            // A path without extension has nothing to lose: its last
            // character would be cut otherwise.
            if (is_null($extension)) {
                return $path;
            }
        }

        // Supports if given extension starts with a dot.
        if ('.' !== $extension[0]) {
            $extension = '.'.$extension;
        }

        return substr($path, 0, -strlen($extension));
    }

    public static function fileWriteAndHash(
        string $fileName,
        string $content
    ): string {
        self::fileWrite($fileName, $content);

        return md5($content);
    }

    public static function fileWrite(
        string $fileName,
        string $content
    ): void {
        $dir = dirname($fileName);

        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($fileName, $content);
    }

    public static function forEachValidFile(
        string $dir,
        callable $callback
    ): void {
        $dir .= ! str_ends_with($dir, FileHelper::FOLDER_SEPARATOR)
            ? FileHelper::FOLDER_SEPARATOR : '';
        $items = scandir($dir);

        foreach ($items as $item) {
            if ('.' !== $item[0]) {
                if (is_dir($dir.$item)) {
                    static::forEachValidFile(
                        $dir.$item.FileHelper::FOLDER_SEPARATOR,
                        $callback
                    );
                } else {
                    $callback($dir.$item);
                }
            }
        }
    }

    public static function trimFirstPathChunk(
        string $path
    ): string {
        return TextHelper::trimFirstChunk(
            $path,
            FileHelper::FOLDER_SEPARATOR
        );
    }

    public static function trimLastPathChunk(
        string $path
    ): string {
        return TextHelper::trimLastChunk(
            $path,
            FileHelper::FOLDER_SEPARATOR
        );
    }

    public static function normalizeDirectoryPath(
        string $path
    ): string {
        $normalized = str_replace('\\', FileHelper::FOLDER_SEPARATOR, $path);
        $normalized = preg_replace(
            '#/+#',
            FileHelper::FOLDER_SEPARATOR,
            $normalized
        );

        return rtrim($normalized, FileHelper::FOLDER_SEPARATOR)
            . FileHelper::FOLDER_SEPARATOR;
    }

    /**
     * @deprecated Use \Wexample\Helpers\Helper\FileHelper::buildRelativePath() instead.
     */
    public static function buildRelativePath(
        string $filePath,
        string $relativeTo
    ): ?string {
        return PhpHelpersFileHelper::buildRelativePath($filePath, $relativeTo);
    }

    /**
     * @deprecated Use \Wexample\PhpFile\Helper\FileSizeHelper::parse() instead.
     */
    public static function convertToBytes(string|int $size): ?int
    {
        return FileSizeHelper::parse($size);
    }

    /**
     * @deprecated Use \Wexample\PhpFile\Helper\FileSizeHelper::format() instead.
     */
    public static function formatBytes(int $bytes): string
    {
        return FileSizeHelper::format($bytes);
    }
}
