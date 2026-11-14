<?php

namespace Wexample\SymfonyHelpers\Helper;

class SystemHelper
{
    public static function getFileOwner(string $path): string
    {
        // Read off the file itself rather than from `ls | awk`, which needed
        // a pipe no escaped command can carry.
        $uid = @fileowner($path);

        if (false === $uid) {
            return '';
        }

        if (function_exists('posix_getpwuid') && $user = posix_getpwuid($uid)) {
            return $user['name'];
        }

        return SystemHelper::exec(['stat', '-c', '%U', $path]);
    }

    /**
     * Runs one command, each item of $commands being one argument of it,
     * passed to the shell escaped: a path or a hash with a space or a quote
     * reaches the program as it was given, and cannot become a second command.
     * An empty string when the command printed nothing or could not be run.
     */
    public static function exec(
        array $commands,
        ?string $workingDir = null,
        ?string $username = null
    ): string {
        $command = SystemHelper::joinCommands(
            array_map(escapeshellarg(...), $commands)
        );

        if ($workingDir) {
            $command = 'cd '.escapeshellarg($workingDir).' && '.$command;
        }

        if ($username) {
            $command = SystemHelper::joinCommands([
                'su',
                '-c',
                escapeshellarg($command),
                '-s',
                '/bin/sh',
                escapeshellarg($username),
            ]);
        }

        // Null when nothing was printed or the command failed, false when the
        // shell could not even be started.
        $output = shell_exec($command);

        return is_string($output) ? trim($output) : '';
    }

    public static function joinCommands(array $commands): string
    {
        return implode(
            ' ',
            $commands
        );
    }
}
