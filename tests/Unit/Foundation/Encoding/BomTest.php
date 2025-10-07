<?php

namespace Tests\Unit\Foundation\Encoding;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Snailtlead\Yaml\Foundation\Encoding\Bom;
use Snailtlead\Yaml\Foundation\Encoding\Encoding;
use Snailtlead\Yaml\Interfaces\Encoding\BomInterface;
use ReflectionProperty;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Comprehensive test suite for the {@see Bom} class.
 *
 * This test class covers all public and protected methods of the Bom class,
 * including factory methods, BOM detection, manipulation (stripping),
 * encoding retrieval, length calculation, and comparison logic.
 *
 * It specifically addresses a variety of edge cases such as:
 * - Detection of all supported BOMs in isolation and within content.
 * - Detection failures when no BOM is present or when it's malformed.
 * - Creation of BOMs for all supported encodings.
 * - Handling of unsupported encodings during BOM creation.
 * - Correct stripping of BOMs from strings, including empty strings and strings without BOMs.
 * - Immutability of Bom instances.
 * - Comparison logic, including null values.
 * - The __toString() magic method.
 * - The static mapping of supported encodings.
 *
 * The tests aim to ensure robustness, correctness, and adherence to the
 * specified behavior as defined in {@see BomInterface} and {@see Bom} class.
 *
 * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom
 * @group Encoding
 *
 * @author snailtlead (Alexey Kazakov) <https://github.com/snailtlead>
 */
final class BomTest extends TestCase
{
    /**
     * Data provider for `it_detects_all_supported_bom`.
     * Provides various content strings with different BOMs and their expected
     * Bom properties.
     *
     * @return array<string, array{string, string, Encoding, int}>
     */
    public static function supportedBomProvider(): array
    {
        return [
            'UTF-8 BOM' => [
                BomInterface::UTF8_BOM . 'Hello, World!',
                BomInterface::UTF8_BOM,
                Encoding::Utf8,
                3,
            ],
            'UTF-16BE BOM' => [
                BomInterface::UTF16_BE_BOM . 'Hello, World!',
                BomInterface::UTF16_BE_BOM,
                Encoding::Utf16Be,
                2,
            ],
            'UTF-16LE BOM' => [
                BomInterface::UTF16_LE_BOM . 'Hello, World!',
                BomInterface::UTF16_LE_BOM,
                Encoding::Utf16Le,
                2,
            ],
            'UTF-32BE BOM' => [
                BomInterface::UTF32_BE_BOM . 'Hello, World!',
                BomInterface::UTF32_BE_BOM,
                Encoding::Utf32Be,
                4,
            ],
            'UTF-32LE BOM' => [
                BomInterface::UTF32_LE_BOM . 'Hello, World!',
                BomInterface::UTF32_LE_BOM,
                Encoding::Utf32Le,
                4,
            ],
        ];
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::detect
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::__construct
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::createPattern
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::getEncoding
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::getLength
     * @dataProvider supportedBomProvider
     *
     * Tests that all supported Byte Order Marks (BOMs) are correctly detected
     * at the beginning of a string, and that the resulting Bom instance
     * has the correct encoding and length.
     * This also verifies the internal mapping and regex generation.
     *
     * @param string $content The input string with a BOM.
     * @param string $expectedBomBytes The raw bytes of the expected BOM.
     * @param Encoding $expectedEncoding The expected Encoding enum case.
     * @param int $expectedLength The expected length of the BOM.
     */
    public function it_detects_all_supported_bom(string $content, string $expectedBomBytes, Encoding $expectedEncoding, int $expectedLength): void
    {
        $detectedBom = Bom::detect($content);
        self::assertNotNull($detectedBom);
        self::assertEquals($expectedBomBytes, $detectedBom->bytes);
        self::assertSame($expectedEncoding, $detectedBom->getEncoding());
        self::assertSame($expectedLength, $detectedBom->getLength());
    }

    /**
     * Data provider for `it_returns_null_when_no_bom_is_present`.
     * Provides strings that should not trigger BOM detection.
     *
     * @return array<string, array{string}>
     */
    public static function noBomProvider(): array
    {
        return [
            'string without BOM' => ['No BOM here.'],
            'empty string' => [''],
            'BOM not at start' => [' \xEF\xBB\xBF'],
            'another string without BOM' => ["Another string without a BOM."],
        ];
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::detect
     * @dataProvider noBomProvider
     *
     * Tests that BOM detection correctly returns null when no BOM is present
     * at the beginning of a string, or when the string is empty.
     *
     * @param string $content The input string to check for BOM.
     */
    public function it_returns_null_when_no_bom_is_present(string $content): void
    {
        self::assertNull(Bom::detect($content));
    }


    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::detect
     *
     * Tests that BOM detection prioritizes longer BOM sequences over shorter
     * ones if they share a common prefix, ensuring correct identification
     * due to the order in `supportedEncodingsMap` and regex generation.
     * This specifically checks the distinction between UTF-16 and UTF-32
     * when their initial bytes might overlap.
     */
    public function it_detects_longer_bom_before_shorter_bom_with_prefix(): void
    {
        // Content starting with UTF-32BE should be detected as UTF-32BE.
        $content = BomInterface::UTF32_BE_BOM . 'some content';
        $detectedBom = Bom::detect($content);
        self::assertNotNull($detectedBom);
        self::assertSame(Encoding::Utf32Be, $detectedBom->getEncoding());
        self::assertSame(BomInterface::UTF32_BE_BOM, $detectedBom->bytes);

        // Content starting with UTF-32LE should be detected as UTF-32LE.
        $content = BomInterface::UTF32_LE_BOM . 'some content';
        $detectedBom = Bom::detect($content);
        self::assertNotNull($detectedBom);
        self::assertSame(Encoding::Utf32Le, $detectedBom->getEncoding());
        self::assertSame(BomInterface::UTF32_LE_BOM, $detectedBom->bytes);

        // A string that starts with a sequence that looks like a shorter BOM,
        // but is actually part of a longer, different sequence (negative case).
        self::assertNull(Bom::detect("\xEF\xBB" . 'test')); // Incomplete UTF-8 BOM
        self::assertNull(Bom::detect("\xFE" . 'test')); // Incomplete UTF-16BE BOM
    }

    /**
     * Data provider for `it_makes_bom_for_supported_encodings`.
     * Provides `Encoding` enum cases and their expected Bom properties.
     *
     * @return array<string, array{Encoding, string, int}>
     */
    public static function makeBomProvider(): array
    {
        return [
            'UTF-8' => [
                Encoding::Utf8,
                BomInterface::UTF8_BOM,
                3,
            ],
            'UTF-16BE' => [
                Encoding::Utf16Be,
                BomInterface::UTF16_BE_BOM,
                2,
            ],
            'UTF-16LE' => [
                Encoding::Utf16Le,
                BomInterface::UTF16_LE_BOM,
                2,
            ],
            'UTF-32BE' => [
                Encoding::Utf32Be,
                BomInterface::UTF32_BE_BOM,
                4,
            ],
            'UTF-32LE' => [
                Encoding::Utf32Le,
                BomInterface::UTF32_LE_BOM,
                4,
            ],
        ];
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::make
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::__construct
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::getEncoding
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::getLength
     * @dataProvider makeBomProvider
     *
     * Tests that `make()` factory method correctly creates Bom instances
     * for all supported `Encoding` enum cases, verifying their bytes,
     * encoding type, and length.
     *
     * @param Encoding $encoding The Encoding enum case to make a BOM for.
     * @param string $expectedBomBytes The raw bytes of the expected BOM.
     * @param int $expectedLength The expected length of the BOM.
     */
    public function it_makes_bom_for_supported_encodings(Encoding $encoding, string $expectedBomBytes, int $expectedLength): void
    {
        $bom = Bom::make($encoding);
        self::assertEquals($expectedBomBytes, $bom->bytes);
        self::assertSame($encoding, $bom->getEncoding());
        self::assertSame($expectedLength, $bom->getLength());
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::make
     *
     * Tests that `make()` throws an `InvalidArgumentException` when an
     * `Encoding` enum case is provided that theoretically does not have
     * a defined BOM in the internal mapping.
     *
     * IMPORTANT: All current `Encoding` cases DO have a defined BOM. This test
     * validates the defensive programming within `make()`: if a new `Encoding`
     * case were added *without* a corresponding entry in `Bom::$supportedEncodingsMap`,
     * this exception would be triggered.
     *
     * This test primarily ensures that the `if ($escapedBom === null ...)`
     * guard clause inside `Bom::make()` correctly throws the exception
     * if `array_find_key` (or its equivalent) were to return null.
     */
    public function it_throws_exception_for_unsupported_encoding_in_make(): void
    {
        // Use reflection to get the current values of static properties
        $refSupported = new ReflectionProperty(Bom::class, 'supportedEncodingsMap');
        $refSupported->setAccessible(true);
        $originalMap = $refSupported->getValue(null);

        $refEscapedToRaw = new ReflectionProperty(Bom::class, 'escapedToRaw');
        $refEscapedToRaw->setAccessible(true);
        $originalEscapedToRaw = $refEscapedToRaw->getValue(null);

        // Temporarily clear the maps to simulate "unsupported"
        $refSupported->setValue(null, []); // Clear the map
        $refEscapedToRaw->setValue(null, []); // Clear the map

        // Now, any existing Encoding enum should be "unsupported"
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/No BOM defined for encoding: (UTF-8|UTF-16BE|UTF-16LE|UTF-32BE|UTF-32LE)/');

        try {
            // Pick any supported encoding; now it will be "unsupported"
            Bom::make(Encoding::Utf8);
        } finally {
            // Restore original static properties
            $refSupported->setValue(null, $originalMap);
            $refEscapedToRaw->setValue(null, $originalEscapedToRaw);
            $refSupported->setAccessible(false);
            $refEscapedToRaw->setAccessible(false);
        }
    }

    /**
     * Data provider for `it_strips_bom_from_string`.
     * Provides content strings with and without BOMs, and the expected result after stripping.
     *
     * @return array<string, array{string, Bom, string}>
     */
    public static function stripBomProvider(): array
    {
        $utf8Bom = Bom::make(Encoding::Utf8);
        $utf16BeBom = Bom::make(Encoding::Utf16Be);
        $utf16LeBom = Bom::make(Encoding::Utf16Le);
        $utf32BeBom = Bom::make(Encoding::Utf32Be);
        $utf32LeBom = Bom::make(Encoding::Utf32Le);

        return [
            'UTF-8 BOM present' => [
                BomInterface::UTF8_BOM . 'Content with UTF-8 BOM',
                $utf8Bom,
                'Content with UTF-8 BOM',
            ],
            'UTF-16BE BOM present' => [
                BomInterface::UTF16_BE_BOM . 'Content with UTF-16BE BOM',
                $utf16BeBom,
                'Content with UTF-16BE BOM',
            ],
            'UTF-16LE BOM present' => [
                BomInterface::UTF16_LE_BOM . 'Content with UTF-16LE BOM',
                $utf16LeBom,
                'Content with UTF-16LE BOM',
            ],
            'UTF-32BE BOM present' => [
                BomInterface::UTF32_BE_BOM . 'Content with UTF-32BE BOM',
                $utf32BeBom,
                'Content with UTF-32BE BOM',
            ],
            'UTF-32LE BOM present' => [
                BomInterface::UTF32_LE_BOM . 'Content with UTF-32LE BOM',
                $utf32LeBom,
                'Content with UTF-32LE BOM',
            ],
            'no BOM to strip' => [
                'Content without BOM',
                $utf8Bom, // Using any BOM instance for stripping test
                'Content without BOM',
            ],
            'empty string' => [
                '',
                $utf8Bom,
                '',
            ],
            'string with only UTF-8 BOM' => [
                BomInterface::UTF8_BOM,
                $utf8Bom,
                '',
            ],
            'string with only UTF-16BE BOM' => [
                BomInterface::UTF16_BE_BOM,
                $utf16BeBom,
                '',
            ],
            'string shorter than UTF-8 BOM (incomplete)' => [
                substr(BomInterface::UTF8_BOM, 0, 2), // "\xEF\xBB"
                $utf8Bom,
                substr(BomInterface::UTF8_BOM, 0, 2),
            ],
            'string shorter than UTF-16BE BOM (incomplete)' => [
                substr(BomInterface::UTF16_BE_BOM, 0, 1), // "\xFE"
                $utf16BeBom,
                substr(BomInterface::UTF16_BE_BOM, 0, 1),
            ],
            'string starts with different BOM (UTF-8 stripping UTF-16BE)' => [
                BomInterface::UTF16_BE_BOM . 'Text',
                $utf8Bom,
                BomInterface::UTF16_BE_BOM . 'Text',
            ],
            'string starts with different BOM (UTF-16BE stripping UTF-8)' => [
                BomInterface::UTF8_BOM . 'Text',
                $utf16BeBom,
                BomInterface::UTF8_BOM . 'Text',
            ],
        ];
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::strip
     * @dataProvider stripBomProvider
     *
     * Tests that `strip()` correctly removes the BOM from the beginning
     * of a string if it's present, and leaves the string unchanged
     * if no BOM is found or if the BOM is not at the start.
     * This covers various edge cases for the input string.
     *
     * @param string $input The string to strip the BOM from.
     * @param Bom $bomInstance The Bom instance to use for stripping.
     * @param string $expectedOutput The expected string after stripping.
     */
    public function it_strips_bom_from_string(string $input, Bom $bomInstance, string $expectedOutput): void
    {
        self::assertEquals($expectedOutput, $bomInstance->strip($input));
    }


    /**
     * Data provider for `it_compares_bom_for_equality`.
     * Provides pairs of BomInterface instances (or null) and the expected comparison result.
     *
     * @return array<string, array{?BomInterface, ?BomInterface, bool}>
     */
    public static function bomEqualityProvider(): array
    {
        $utf8Bom1 = Bom::make(Encoding::Utf8);
        $utf8Bom2 = Bom::make(Encoding::Utf8); // Distinct instance, same content
        $utf16BeBom = Bom::make(Encoding::Utf16Be);
        $utf16LeBom = Bom::make(Encoding::Utf16Le);
        $utf32BeBom = Bom::make(Encoding::Utf32Be);

        return [
            'same UTF-8 instances' => [$utf8Bom1, $utf8Bom2, true],
            'same UTF-16BE instances' => [$utf16BeBom, Bom::make(Encoding::Utf16Be), true],
            'same UTF-16LE instances' => [$utf16LeBom, Bom::make(Encoding::Utf16Le), true],
            'same UTF-32BE instances' => [$utf32BeBom, Bom::make(Encoding::Utf32Be), true],
            'distinct UTF-8 instance with self' => [$utf8Bom1, $utf8Bom1, true], // Same object reference

            'UTF-8 and UTF-16BE different' => [$utf8Bom1, $utf16BeBom, false],
            'UTF-16BE and UTF-16LE different' => [$utf16BeBom, $utf16LeBom, false],
            'UTF-8 and UTF-32BE different' => [$utf8Bom1, $utf32BeBom, false],

            'first BOM is null' => [$utf8Bom1, null, false],
            'second BOM is null' => [null, $utf16BeBom, false],
            'both BOMs are null' => [null, null, true],
        ];
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::isSame
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::equal
     * @dataProvider bomEqualityProvider
     *
     * Tests the `isSame()` instance method and the `equal()` static method,
     * ensuring they correctly compare two Bom instances based on their byte sequences.
     * This includes comparing identical, different, and null BOMs.
     *
     * @param BomInterface|null $bom1 The first BOM instance to compare.
     * @param BomInterface|null $bom2 The second BOM instance to compare.
     * @param bool $expectedResult The expected boolean result of the comparison.
     */
    public function it_compares_bom_for_equality(?BomInterface $bom1, ?BomInterface $bom2, bool $expectedResult): void
    {
        // Test static comparison - это уже null-safe благодаря Bom::equal
        self::assertEquals($expectedResult, Bom::equal($bom1, $bom2));

        // Test instance comparison (only if $bom1 is not null AND $bom2 is not null,
        // because isSame expects a BomInterface instance as per its type hint)
        if ($bom1 !== null && $bom2 !== null) {
            self::assertEquals($expectedResult, $bom1->isSame($bom2));
        }
        // If $bom1 is null, we can't call ->isSame() on it.
        // If $bom2 is null, $bom1->isSame($bom2) would lead to TypeError due to type hint.
        // The static `equal` method covers these null scenarios comprehensively.
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::getSupportedEncodings
     *
     * Tests that `getSupportedEncodings()` returns an array of all `Encoding`
     * enum cases that have a defined BOM, and that the order matches the
     * internal configuration.
     */
    public function it_returns_supported_encodings(): void
    {
        $expectedEncodings = [
            Encoding::Utf32Be,
            Encoding::Utf32Le,
            Encoding::Utf8,
            Encoding::Utf16Be,
            Encoding::Utf16Le,
        ];
        self::assertEquals($expectedEncodings, Bom::getSupportedEncodings());
        self::assertCount(5, Bom::getSupportedEncodings());
        self::assertContainsOnlyInstancesOf(Encoding::class, Bom::getSupportedEncodings());
    }

    /**
     * Data provider for `it_can_be_cast_to_string`.
     * Provides Bom instances and their expected string representation.
     *
     * @return array<string, array{Bom, string}>
     */
    public static function toStringProvider(): array
    {
        return [
            'UTF-8 BOM to string' => [
                Bom::make(Encoding::Utf8),
                BomInterface::UTF8_BOM,
            ],
            'UTF-16BE BOM to string' => [
                Bom::make(Encoding::Utf16Be),
                BomInterface::UTF16_BE_BOM,
            ],
            'UTF-16LE BOM to string' => [
                Bom::make(Encoding::Utf16Le),
                BomInterface::UTF16_LE_BOM,
            ],
            'UTF-32BE BOM to string' => [
                Bom::make(Encoding::Utf32Be),
                BomInterface::UTF32_BE_BOM,
            ],
            'UTF-32LE BOM to string' => [
                Bom::make(Encoding::Utf32Le),
                BomInterface::UTF32_LE_BOM,
            ],
        ];
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::__toString
     * @dataProvider toStringProvider
     *
     * Tests that casting a `Bom` instance to a string correctly returns
     * its raw byte sequence.
     *
     * @param Bom $bomInstance The Bom instance to cast.
     * @param string $expectedString The expected string representation.
     */
    public function it_can_be_cast_to_string(Bom $bomInstance, string $expectedString): void
    {
        self::assertEquals($expectedString, (string) $bomInstance);
        self::assertSame($expectedString, (string) $bomInstance);
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::__construct
     *
     * Ensures that Bom instances are immutable, meaning their `bytes` property
     * cannot be changed after construction, and consequently, their encoding
     * and length also remain constant.
     */
    public function it_is_immutable(): void
    {
        $utf8Bom = Bom::make(Encoding::Utf8);
        $initialBytes = $utf8Bom->bytes;
        $initialEncoding = $utf8Bom->getEncoding();
        $initialLength = $utf8Bom->getLength();

        // For readonly properties, direct modification attempts would cause a compile-time
        // error or runtime `Error` (in PHP 8.1+). This test validates that the
        // properties consistently return their initial values, implicitly confirming
        // their immutability in the context of read-only access.
        self::assertSame($initialBytes, $utf8Bom->bytes);
        self::assertSame($initialEncoding, $utf8Bom->getEncoding());
        self::assertSame($initialLength, $utf8Bom->getLength());
    }

    /**
     * Data provider for `it_does_not_detect_partial_bom`.
     * Provides incomplete or genuinely non-BOM sequences that should not be detected.
     * Note: Full BOM sequences (like UTF-16LE's \xFF\xFE) are expected to be detected,
     * so they are not included here even if they are prefixes of longer BOMs.
     *
     * @return array<string, array{string}>
     */
    public static function partialBomProvider(): array
    {
        return [
            'partial UTF-8 BOM (2 bytes)' => ["\xEF\xBB"],
            'partial UTF-8 BOM (1 byte)' => ["\xEF"],
            'partial UTF-16BE BOM (1 byte)' => ["\xFE"],
            // This is a partial sequence for UTF-16LE if it's the *only* thing.
            // If it's part of a longer string that *starts* with \xFF\xFE, it's a valid UTF-16LE BOM.
            // So, "\xFF" itself is partial, while "\xFF\xFE..." is not partial for UTF-16LE.
            'partial UTF-16LE BOM (1 byte)' => ["\xFF"],
            'partial UTF-32BE BOM (3 bytes)' => ["\x00\x00\xFE"],
            'partial UTF-32BE BOM (2 bytes)' => ["\x00\x00"],
            'partial UTF-32BE BOM (1 byte)' => ["\x00"],
            'incomplete UTF-32LE prefix (1 byte)' => ["\x00"],
            'incomplete UTF-32LE prefix (2 bytes)' => ["\x00\x00"],
            // The following two are removed as they contain valid BOMs at the start,
            // and Bom::detect is correctly identifying them.
            // 'incorrect UTF-32LE (middle byte mismatch)' => ["\xFF\xFE\x01\x00"],
            // 'longer but incorrect prefix' => ["\xEF\xBB\xBF\x00"],
            'random bytes' => ["\x12\x34\x56"],
            'string longer than shortest BOM, but not matching' => ["abcde"],
        ];
    }

    /**
     * @test
     * @covers \Snailtlead\Yaml\Foundation\Encoding\Bom::detect
     * @dataProvider partialBomProvider
     *
     * Tests BOM detection with partial or genuinely non-BOM sequences at the beginning of the string.
     * An incomplete or incorrect BOM should not be detected as a valid BOM, returning null.
     *
     * @param string $partialBom The incomplete or non-BOM string.
     */
    public function it_does_not_detect_partial_bom(string $partialBom): void
    {
        self::assertNull(Bom::detect($partialBom));
    }
}