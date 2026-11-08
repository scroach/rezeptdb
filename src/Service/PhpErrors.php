<?php

namespace App\Service;

/**
 * Runs a callable while turning PHP warnings/notices into exceptions.
 *
 * Some PHP built-ins (getimagesize, file_get_contents, stat, ...) report
 * expected failures via E_WARNING and return false. Converting those warnings
 * into exceptions keeps the failure reason available and avoids the silent
 * error suppression of the "@" operator.
 */
final class PhpErrors
{
    public static function run(callable $callback): mixed
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            // Respect explicitly silenced errors inside third-party code.
            if ((error_reporting() & $severity) === 0) {
                return false;
            }

            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }
}
