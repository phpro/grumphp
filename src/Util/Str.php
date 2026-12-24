<?php

declare(strict_types=1);

namespace GrumPHP\Util;

final class Str
{
    /**
     * String contains one of the provided needles
     */
    public static function containsOneOf(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && mb_strpos($haystack, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Split $value on ",", trim the individual parts and
     * de-deduplicate the remaining values
     *
     * @param non-empty-string $delimiter
     */
    public static function explodeWithCleanup(string $delimiter, string $value): array
    {
        return array_unique(array_map(function (string $value) {
            return trim($value);
        }, array_filter(explode($delimiter, $value))));
    }

    /**
     * Files in a FilesCollection have no leading "./", so a configured path must not have one either when matching.
     */
    public static function removeCurrentDirPrefix(string $path): string
    {
        return preg_replace('#^(\./)+#', '', $path);
    }
}
