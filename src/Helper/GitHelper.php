<?php

namespace Wexample\SymfonyHelpers\Helper;

use DateTime;
use Wexample\PhpDate\Helper\DateHelper;

class GitHelper
{
    public static function getTagsForLastCommit(?string $repo = null): array
    {
        if (is_null($repo)) {
            $repo = getcwd();
        }

        $repoGit = realpath($repo).'/.git/';

        if (! is_dir($repoGit)) {
            return [];
        }

        $fileOwner = SystemHelper::getFileOwner($repoGit);

        $lastCommitHash = SystemHelper::exec(
            ['git', 'rev-parse', 'HEAD'],
            $repo,
            $fileOwner,
        );

        $tags = SystemHelper::exec(
            ['git', 'tag', '--contains', $lastCommitHash],
            $repo,
            $fileOwner,
        );

        return $tags ? explode(PHP_EOL, $tags) : [];
    }

    public static function readLog(
        string $dir,
        null|int|DateTime $limit = 100
    ): array {
        $exec = [];
        // Pointed at the repository rather than moved into it: chdir() would
        // change the directory of the whole process, of a worker serving the
        // next requests too.
        // Git is asked for no more commits than the limit: the whole history
        // would be read otherwise, to keep its first lines.
        $max = is_int($limit) && $limit > 0 ? ' -n '.$limit : '';
        exec('git -C '.escapeshellarg($dir).' log'.$max." --date=format-local:'%Y-%m-%d %H:%M:%S'", $exec);

        $history = [];
        $commit = [];
        $count = 0;
        foreach ($exec as $line) {
            if (str_starts_with($line, 'commit')) {
                if (! empty($commit)) {
                    $history[] = (object) $commit;

                    if (is_int($limit) && ++$count >= $limit) {
                        return $history;
                    } elseif ($limit instanceof DateTime && $commit['date'] < $limit) {
                        array_pop($history);

                        return $history;
                    }

                    $commit = [];
                }
                $commit['hash'] = trim(substr($line, strlen('commit')));
            } elseif (str_starts_with($line, 'Author')) {
                $commit['author'] = trim(substr($line, strlen('Author:')));
            } elseif (str_starts_with($line, 'Date')) {
                $commit['date'] = DateTime::createFromFormat(
                    DateHelper::DATE_PATTERN_TIME_DEFAULT,
                    trim(substr($line, strlen('Date:')))
                );
            } else {
                $commit['message'] ??= '';
                $commit['message'] .= trim($line);
            }
        }

        // The last commit read has no following one to close it: it is kept
        // here, unless it is older than the date asked for.
        if (! empty($commit) && ! ($limit instanceof DateTime && $commit['date'] < $limit)) {
            $history[] = (object) $commit;
        }

        return $history;
    }
}
