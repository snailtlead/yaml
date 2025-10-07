<?php

namespace Snailtlead\Yaml\Interfaces\Encoding;

use Snailtlead\Yaml\Foundation\Encoding\Encoding;
use Stringable;

/**
 * Interface for Byte Order Mark (BOM) definition and handling.
 *
 * This interface defines the contract for classes that represent and manipulate
 * Byte Order Mark sequences, which are used to indicate the byte order and
 * encoding of Unicode text. It provides constants for common BOM sequences
 * and methods for interacting with them.
 *
 * @author snailtlead (Alexey Kazakov) <https://github.com/snailtlead>
 * @implements Stringable
 */
interface BomInterface extends Stringable
{
    // --- Standard BOM Byte Sequences ---
    /**
     * UTF-8 Byte Order Mark (BOM) sequence.
     * Represents the actual bytes for UTF-8 BOM.
     *
     * @var string 3-byte sequence: `EF BB BF`
     */
    public const string UTF8_BOM = "\xEF\xBB\xBF";

    /**
     * UTF-16 Big Endian Byte Order Mark (BOM) sequence.
     * Represents the actual bytes for UTF-16BE BOM.
     *
     * @var string 2-byte sequence: `FE FF`
     */
    public const string UTF16_BE_BOM = "\xFE\xFF";

    /**
     * UTF-16 Little Endian Byte Order Mark (BOM) sequence.
     * Represents the actual bytes for UTF-16LE BOM.
     *
     * @var string 2-byte sequence: `FF FE`
     */
    public const string UTF16_LE_BOM = "\xFF\xFE";

    /**
     * UTF-32 Big Endian Byte Order Mark (BOM) sequence.
     * Represents the actual bytes for UTF-32BE BOM.
     *
     * @var string 4-byte sequence: `00 00 FE FF`
     */
    public const string UTF32_BE_BOM = "\x00\x00\xFE\xFF";

    /**
     * UTF-32 Little Endian Byte Order Mark (BOM) sequence.
     * Represents the actual bytes for UTF-32LE BOM.
     *
     * @var string 4-byte sequence: `FF FE 00 00`
     */
    public const string UTF32_LE_BOM = "\xFF\xFE\x00\x00";

    // --- Escaped BOM Byte Sequences (for string representation, regex, etc.) ---
    /**
     * Escaped UTF-8 Byte Order Mark (BOM) sequence.
     * This string uses PHP's escaped hexadecimal notation for byte values,
     * suitable for embedding directly in code or regular expression patterns.
     *
     * @var string 3-byte sequence: `\xEF\xBB\xBF`
     */
    public const string UTF8_ESCAPED_BOM = '\xEF\xBB\xBF';

    /**
     * Escaped UTF-16 Big Endian Byte Order Mark (BOM) sequence.
     * Uses PHP's escaped hexadecimal notation.
     *
     * @var string 2-byte sequence: `\xFE\xFF`
     */
    public const string UTF16_BE_ESCAPED_BOM = '\xFE\xFF';

    /**
     * Escaped UTF-16 Little Endian Byte Order Mark (BOM) sequence.
     * Uses PHP's escaped hexadecimal notation.
     *
     * @var string 2-byte sequence: `\xFF\xFE`
     */
    public const string UTF16_LE_ESCAPED_BOM = '\xFF\xFE';

    /**
     * Escaped UTF-32 Big Endian Byte Order Mark (BOM) sequence.
     * Uses PHP's escaped hexadecimal notation.
     *
     * @var string 4-byte sequence: `\x00\x00\xFE\xFF`
     */
    public const string UTF32_BE_ESCAPED_BOM = '\x00\x00\xFE\xFF';

    /**
     * Escaped UTF-32 Little Endian Byte Order Mark (BOM) sequence.
     * Uses PHP's escaped hexadecimal notation.
     *
     * @var string 4-byte sequence: `\xFF\xFE\x00\x00`
     */
    public const string UTF32_LE_ESCAPED_BOM = '\xFF\xFE\x00\x00';

    /**
     * Returns the corresponding {@see Encoding} enum case for this BOM instance.
     *
     * This method provides a type-safe representation of the character encoding
     * associated with this BOM (e.g., `Encoding::Utf8`). The encoding is determined
     * at the time of the Bom instance's creation and cached.
     *
     * @return Encoding The {@see Encoding} enum case representing the character encoding associated with this BOM.
     */
    public function getEncoding(): Encoding;

    /**
     * Returns the length of the BOM sequence in bytes.
     *
     * @return int The number of bytes that constitute this BOM sequence.
     */
    public function getLength(): int;

    /**
     * Strips this BOM sequence from the beginning of an input string.
     *
     * If the input string starts with this BOM, the BOM bytes are removed.
     * Otherwise, the original string is returned unchanged.
     *
     * @param string $input The string from which to strip the BOM.
     * @return string The input string without the leading BOM sequence.
     */
    public function strip(string $input): string;

    /**
     * Compares this BOM instance with another {@see BomInterface} instance for equality.
     *
     * Two BOM instances are considered the same if they represent identical byte sequences.
     * This comparison is independent of how each BOM instance was created (e.g., detected,
     * or created via a factory method).
     *
     * @param BomInterface $bom The other BOM instance to compare against.
     * @return bool `true` if both BOMs have the same byte sequence, `false` otherwise.
     */
    public function isSame(BomInterface $bom): bool;

    /**
     * Returns the raw byte sequence of the BOM when cast to a string.
     *
     * This magic method allows instances of `BomInterface` to be treated directly
     * as strings in contexts that expect them (e.g., `echo $bom;` or string concatenation).
     *
     * @return string The raw byte sequence of the BOM.
     */
    public function __toString(): string;
}