<?php

declare(strict_types=1);

namespace JDZ\Captcha;

/**
 * Reads the numbers of a request: the widget's JSON payload (ints, or floats for a
 * click between two pixels) and the form post (strings). A value no int can hold is
 * refused, so a crafted `1e30` never reaches an `(int)` cast (PHP 8.5 warns on it).
 *
 * @internal
 */
final class Input
{
    /**
     * A whole number: an int, or a string or float that holds one. Null otherwise.
     */
    public static function int(mixed $value): ?int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_string($value) || \is_float($value)) {
            $int = \filter_var($value, \FILTER_VALIDATE_INT);

            return false === $int ? null : $int;
        }

        return null;
    }

    /**
     * A position in pixels: an int, or a numeric string or float, the fraction cut.
     * Null for anything else, and for a value beyond a billion pixels.
     */
    public static function pixel(mixed $value): ?int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_float($value) || (\is_string($value) && \is_numeric($value))) {
            $float = (float) $value;

            if (\is_finite($float) && \abs($float) < 1e9) {
                return (int) $float;
            }
        }

        return null;
    }
}
