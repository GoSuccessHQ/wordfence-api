<?php

declare(strict_types=1);

namespace GoSuccess\Wordfence\Model;

/**
 * A range of affected versions. `*` on either side means "any version" on that side.
 */
final readonly class VersionRange
{
    public const string ANY = '*';

    public function __construct(
        public string $fromVersion,
        public bool $fromInclusive,
        public string $toVersion,
        public bool $toInclusive,
    ) {}

    /**
     * Whether the version lies in the range, compared like WordPress compares
     * versions (`version_compare`). Trailing zero segments, also before a
     * suffix, and a trailing dot do not count (`1.0` equals `1.0.0`, `1.0-beta`
     * lies below both, `1.0.0-1` between `1.0` and `1.0.1`, and the bound `1.0.`
     * means `1.0`); an empty version is never contained.
     */
    public function contains(string $version): bool
    {
        if (self::trim($version) === '') {
            return false;
        }

        if ($this->fromVersion !== self::ANY) {
            $lower = self::compare($version, $this->fromVersion);

            if ($lower < 0 || ($lower === 0 && !$this->fromInclusive)) {
                return false;
            }
        }

        if ($this->toVersion !== self::ANY) {
            $upper = self::compare($version, $this->toVersion);

            if ($upper > 0 || ($upper === 0 && !$this->toInclusive)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @internal
     */
    public static function fromFields(Fields $fields): self
    {
        return new self(
            fromVersion: $fields->string('from_version'),
            fromInclusive: $fields->bool('from_inclusive'),
            toVersion: $fields->string('to_version'),
            toInclusive: $fields->bool('to_inclusive'),
        );
    }

    /**
     * `version_compare` of both versions with their leading numbers filled up with
     * zeros to the same length. Dropping zeros instead would move what follows them
     * to another position: `3.0.0-1` is 3.0.0.1, not 3.1.
     */
    private static function compare(string $a, string $b): int
    {
        [$aNumbers, $aSuffix] = self::split($a);
        [$bNumbers, $bSuffix] = self::split($b);

        // A version without leading numbers is not a release 0.
        if ($aNumbers !== [] && $bNumbers !== []) {
            $length = max(\count($aNumbers), \count($bNumbers));
            $aNumbers = array_pad($aNumbers, $length, '0');
            $bNumbers = array_pad($bNumbers, $length, '0');
        }

        return version_compare(implode('.', $aNumbers) . $aSuffix, implode('.', $bNumbers) . $bSuffix);
    }

    /**
     * The leading numbers, split at the separators of `version_compare` (anything
     * but letters and digits), and the rest without trailing zero segments.
     *
     * @return array{list<string>, string}
     */
    private static function split(string $version): array
    {
        $version = self::trim($version);
        $length = preg_match('/^\d+(?:[^a-z\d]+\d+)*/i', $version, $matches) === 1 ? \strlen($matches[0]) : 0;
        $numbers = preg_split('/\D+/', substr($version, 0, $length), -1, \PREG_SPLIT_NO_EMPTY);

        return [
            $numbers === false ? [] : $numbers,
            (string) preg_replace('/(?<=\d)(?:\.0+)+$/', '', substr($version, $length)),
        ];
    }

    private static function trim(string $version): string
    {
        return rtrim(trim($version), '.');
    }
}
