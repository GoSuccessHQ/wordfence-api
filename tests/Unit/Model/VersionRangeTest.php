<?php

declare(strict_types=1);

namespace GoSuccess\Wordfence\Tests\Unit\Model;

use GoSuccess\Wordfence\Enum\SoftwareType;
use GoSuccess\Wordfence\Model\Software;
use GoSuccess\Wordfence\Model\VersionRange;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(VersionRange::class)]
#[CoversClass(Software::class)]
final class VersionRangeTest extends TestCase
{
    #[DataProvider('ranges')]
    public function testContains(string $from, bool $fromInclusive, string $to, bool $toInclusive, string $version, bool $expected): void
    {
        self::assertSame($expected, new VersionRange($from, $fromInclusive, $to, $toInclusive)->contains($version));
    }

    /**
     * @return iterable<string, array{string, bool, string, bool, string, bool}>
     */
    public static function ranges(): iterable
    {
        yield 'upper bound inclusive' => ['1.0.0', true, '1.2.3', true, '1.2.3', true];
        yield 'upper bound exclusive' => ['1.0.0', true, '1.2.3', false, '1.2.3', false];
        yield 'lower bound exclusive' => ['1.0.0', false, '1.2.3', true, '1.0.0', false];
        yield 'inside' => ['1.0.0', true, '1.2.3', true, '1.1', true];
        yield 'below' => ['1.0.0', true, '1.2.3', true, '0.9.9', false];
        yield 'above' => ['1.0.0', true, '1.2.3', true, '1.2.4', false];
        yield 'any lower, trailing dot' => ['*', true, '1.0.', true, '1.0', true];
        yield 'any lower, above the trailing dot' => ['*', true, '1.0.', true, '1.0.1', false];
        yield 'any upper' => ['2.0', true, '*', true, '9.9', true];
        yield 'any upper, below' => ['2.0', true, '*', true, '1.9', false];
        yield 'any version' => ['*', true, '*', true, '0.1', true];
        yield 'single version, other spelling' => ['1.0', true, '1.0', true, '1.0.0', true];
        yield 'empty version' => ['1.0', true, '2.0', true, '', false];
        yield 'any upper, exclusive flag ignored' => ['1.0', true, '*', false, '99', true];
        yield 'pre-release below an inclusive bound' => ['*', true, '1.0', true, '1.0-beta', true];
        yield 'release candidate below the bound' => ['*', true, '1.0', true, '1.0RC1', true];
        yield 'dev below the bound' => ['*', true, '1.0', true, '1.0-dev', true];
        yield 'pre-release below an exclusive bound' => ['*', true, '1.0.0', false, '1.0.0-beta', true];
        yield 'release above a pre-release bound' => ['1.0-beta', true, '*', true, '1.0', true];
        yield 'release in a range from a pre-release' => ['1.0-beta', true, '2.0', true, '1.0.0', true];
        yield 'ten is not one' => ['*', true, '1.0', true, '10', false];
        yield 'patch ten above patch one' => ['*', true, '1.0.1', true, '1.0.10', false];
        yield 'minor ten above minor one' => ['*', true, '1.1', true, '1.10', false];
        yield 'patch above a short bound' => ['*', true, '2', true, '2.0.1', false];
        yield 'four segments' => ['1.0', true, '1.0', true, '1.0.0.0', true];
        yield 'build after zeros below the bound' => ['*', true, '3.0.5', true, '3.0.0-1', true];
        yield 'build after zeros above its release' => ['*', true, '3.0', true, '3.0.0-1', false];
        yield 'build with a plus' => ['*', true, '1.0.5', true, '1.0.0+1', true];
        yield 'build with an underscore' => ['*', true, '1.0.5', true, '1.0.0_1', true];
        yield 'patch level after zeros below the bound' => ['*', true, '1.0.1', true, '1.0.0-p1', true];
        yield 'pre-release after a dot below the bound' => ['*', true, '2.0', true, '2.0.beta1', true];
        yield 'patch level without zeros below the next patch' => ['*', true, '1.2.1', true, '1.2-p1', true];
        yield 'other characters do not start a segment' => ['*', true, '3.5', true, '3.5 (2)', true];
        yield 'tilde does not start a segment' => ['*', true, '1.2.3', true, '1.2.3~1', true];
        yield 'build below the lower bound' => ['2.1', true, '2.1.5', true, '2.0-1', false];
        yield 'version above a build bound' => ['*', true, '1.0-1', true, '1.0.5', false];
        yield 'pre-release, other number of zeros' => ['1.0-beta', true, '1.0-beta', true, '1.0.0-beta', true];
        yield 'trailing zeros after a pre-release' => ['1.0-beta1', true, '1.0-beta1', true, '1.0-beta1.0', true];
        yield 'no leading number is below any release' => ['0', true, '*', true, 'beta1', false];
    }

    public function testSoftwareAffectsIfAnyRangeContains(): void
    {
        $software = new Software(null, SoftwareType::Plugin, 'Example', 'example', [
            '1.0 - 1.1' => new VersionRange('1.0', true, '1.1', true),
            '2.0 - 2.1' => new VersionRange('2.0', true, '2.1', true),
        ], true, ['1.2', '2.2'], null);

        self::assertTrue($software->affects('2.0.5'));
        self::assertTrue($software->affects('1.0'));
        self::assertFalse($software->affects('1.5'));
        self::assertFalse($software->affects('2.2'));
    }
}
