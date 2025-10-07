<?php

namespace Tests\Unit\Foundation\Encoding;

use PHPUnit\Framework\TestCase;
use Snailtlead\Yaml\Foundation\Encoding\Encoding;

/**
 * Test suite for the Encoding enum.
 *
 * @covers \Snailtlead\Yaml\Foundation\Encoding\Encoding
 * @group Encoding
 * @author snailtlead (Alexey Kazakov) <https://github.com/snailtlead>
 */
final class EncodingTest extends TestCase
{
    /**
     * @test
     * Verifies that the toArray() method returns a correct list of encoding values.
     *
     * This test ensures that the factory method correctly extracts all string
     * values from the enum cases, which is critical for functions that rely on this list.
     *
     * @return void
     */
    public function it_returns_correct_array_of_values(): void
    {
        $expected = [
            'UTF-8',
            'UTF-16BE',
            'UTF-16LE',
            'UTF-32BE',
            'UTF-32LE',
        ];

        $this->assertSame($expected, Encoding::toArray());
    }
}