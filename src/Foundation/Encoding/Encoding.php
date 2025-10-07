<?php

namespace Snailtlead\Yaml\Foundation\Encoding;

/**
 * Defines the set of character encodings supported by the YAML component,
 * as required by the YAML 1.2 specification.
 *
 * This enum ensures type-safe handling of encodings throughout the library.
 *
 * @author snailtlead (Alexey Kazakov) <https://github.com/snailtlead>
 * @internal This enum is primarily for internal use within the Snailtlead\Yaml component.
 *
 * @important The declaration order of the cases in this enum is CRITICAL for
 *             the {@see \Snailtlead\Yaml\Foundation\Encoding\Encoder::detect()} method.
 *             The `mb_detect_encoding` function (used by `Encoder::detect()`) returns
 *             the *first* encoding from its provided list for which the input string is valid.
 *
 *             Therefore, the order `Utf8`, `Utf16Be`, `Utf16Le`, `Utf32Be`, `Utf32Le`
 *             is essential. For ambiguous inputs (e.g., an empty string or data
 *             valid in multiple encodings), `Utf8` will be prioritized, aligning
 *             with YAML's default assumption when no Byte Order Mark (BOM) is present.
 *             Changing this order will alter encoding detection behavior.
 */
enum Encoding: string
{
    /**
     * Represents the UTF-8 character encoding.
     * @var string
     */
    case Utf8 = 'UTF-8';

    /**
     * Represents the UTF-16 Big Endian character encoding.
     * @var string
     */
    case Utf16Be = 'UTF-16BE';

    /**
     * Represents the UTF-16 Little Endian character encoding.
     * @var string
     */
    case Utf16Le = 'UTF-16LE';

    /**
     * Represents the UTF-32 Big Endian character encoding.
     * @var string
     */
    case Utf32Be = 'UTF-32BE';

    /**
     * Represents the UTF-32 Little Endian character encoding.
     * @var string
     */
    case Utf32Le = 'UTF-32LE';

    /**
     * Returns an array of all supported encoding names as strings.
     *
     * This method provides a type-safe way to retrieve all string values from the enum cases,
     * making it suitable for functions like `mb_detect_encoding` that expect an array
     * of encoding names. The order of elements in the returned array directly corresponds
     * to the declaration order of the enum cases, which is critical for encoding detection.
     *
     * @return string[] An indexed array where each element is a string representing an encoding name (e.g., 'UTF-8').
     */
    public static function toArray(): array
    {
        return array_map(
            fn(self $case) => $case->value,
            self::cases()
        );
    }
}