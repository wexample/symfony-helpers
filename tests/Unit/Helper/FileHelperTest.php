<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Helper\FileHelper;
use Wexample\SymfonyHelpers\Helper\SystemHelper;

class FileHelperTest extends TestCase
{
    public function testDeletingATreeRemovesALinkAndKeepsWhatItPointsAt(): void
    {
        $root = sys_get_temp_dir().'/file helper '.uniqid();
        $tree = $root.'/tree';
        $outside = $root.'/outside';
        mkdir($tree.'/sub', 0755, true);
        mkdir($outside.'/kept-dir', 0755, true);
        file_put_contents($tree.'/sub/file.txt', 'in the tree');
        file_put_contents($outside.'/kept.txt', 'outside the tree');
        symlink($outside.'/kept-dir', $tree.'/linked-dir');
        symlink($outside.'/kept.txt', $tree.'/linked-file');

        try {
            FileHelper::deleteRecursive($tree);

            $this->assertFileExists($outside.'/kept.txt');
            $this->assertDirectoryExists($outside.'/kept-dir');
            // The directory given is emptied, links included, and stays.
            $this->assertSame(['.', '..'], scandir($tree));
        } finally {
            SystemHelper::exec(['rm', '-rf', $root]);
        }
    }

    public function testAPathWithoutExtensionIsLeftAsItIs(): void
    {
        $this->assertSame('README', FileHelper::removeExtension('README'));
        // The dot of a directory is not the file's.
        $this->assertSame('/path.d/file', FileHelper::removeExtension('/path.d/file'));
    }

    public function testTheExtensionIsRemovedWithOrWithoutItsDot(): void
    {
        $this->assertSame('/path.d/file', FileHelper::removeExtension('/path.d/file.txt'));
        $this->assertSame('file', FileHelper::removeExtension('file.txt', 'txt'));
        $this->assertSame('file', FileHelper::removeExtension('file.txt', '.txt'));
    }
}
