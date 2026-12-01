<?php

declare(strict_types=1);

/**
 * Durations LG splits into hours, minutes and seconds (timer.remainHour + timer.remainMinute) as one
 * variable in seconds with Symcon's duration presentation, plus the progress in percent where a
 * remaining and a total time are both there. Only read-only parts are joined: a writable timer keeps
 * its parts for commands. The part variables stay, scripts that read them keep working.
 */
final class CapabilityDerivedTimes
{
    private const FACTORS = ['HOUR' => 3600, 'MINUTE' => 60, 'SECOND' => 1];
    private const NAMES = ['REMAIN' => 'Remaining Time', 'TOTAL' => 'Total Time', 'RUNNING' => 'Running Time'];

    /**
     * Adds the derived capabilities to $caps (keyed by ident); an ident that already exists is left alone.
     * @param array<string, array<string, mixed>> $caps
     */
    public static function add(array &$caps, ThinQNaming $naming): void
    {
        $groups = [];
        foreach ($caps as $cap) {
            $ident = (string)($cap['ident'] ?? '');
            if (!preg_match('/^(?:(.+)_)?(REMAIN|TOTAL|RUNNING)_(HOUR|MINUTE|SECOND)$/', $ident, $m)
                || strtolower((string)($cap['action']['enableWhen'] ?? '')) !== 'never'
                || !in_array(strtolower((string)($cap['type'] ?? '')), ['integer', 'float'], true)) {
                continue;
            }
            $groups[$m[1]][$m[2]][$m[3]] = $cap;
        }

        foreach ($groups as $base => $kinds) {
            $prefix = $base !== '' ? $base . '_' : '';
            $sources = [];
            foreach ($kinds as $kind => $parts) {
                if (count($parts) < 2) {
                    continue; // a single part is already the whole duration
                }
                $first = reset($parts);
                $sources[$kind] = array_map(fn(array $c, string $unit): array => ['read' => $c['read'], 'factor' => self::FACTORS[$unit]],
                    $parts, array_keys($parts));
                self::put($caps, [
                    'ident' => $prefix . $kind . '_TIME',
                    'name' => self::namePrefix($first, $naming) . $naming->t(self::NAMES[$kind]),
                    'type' => 'integer',
                    'location' => $first['location'] ?? null,
                    'read' => ['derived' => ['seconds' => $sources[$kind]]],
                    'create' => $first['create'] ?? ['when' => 'always', 'keys' => []],
                    'action' => ['enableWhen' => 'never', 'writeableKeys' => [], 'reassertOn' => []],
                    'presentation' => ['kind' => 'duration'],
                ]);
            }
            if (isset($sources['REMAIN'], $sources['TOTAL'])) {
                $first = reset($kinds['REMAIN']);
                self::put($caps, [
                    'ident' => $prefix . 'PROGRESS',
                    'name' => self::namePrefix($first, $naming) . $naming->t('Progress'),
                    'type' => 'integer',
                    'location' => $first['location'] ?? null,
                    'read' => ['derived' => ['progress' => ['remain' => $sources['REMAIN'], 'total' => $sources['TOTAL']]]],
                    'create' => $first['create'] ?? ['when' => 'always', 'keys' => []],
                    'action' => ['enableWhen' => 'never', 'writeableKeys' => [], 'reassertOn' => []],
                    'presentation' => ['kind' => 'value', 'suffix' => ' %', 'digits' => 0, 'min' => 0, 'max' => 100],
                ]);
            }
        }
    }

    /**
     * Value of a derived read: seconds of a duration, or the progress 0–100 (0 while no total is reported).
     * @param array<string, mixed> $derived
     * @param Closure(array<string, mixed>): mixed $read reads one part by its 'read' section
     */
    public static function read(array $derived, Closure $read): ?int
    {
        if (isset($derived['seconds'])) {
            return self::seconds($derived['seconds'], $read);
        }
        $remain = self::seconds($derived['progress']['remain'] ?? [], $read);
        $total = self::seconds($derived['progress']['total'] ?? [], $read);
        if ($remain === null || $total === null) {
            return null;
        }
        return $total > 0 ? max(0, min(100, (int)round(($total - $remain) * 100 / $total))) : 0;
    }

    /** @param array<int, array{read: array<string, mixed>, factor: int}> $parts */
    private static function seconds(array $parts, Closure $read): ?int
    {
        $sum = null;
        foreach ($parts as $part) {
            $v = $read($part['read']);
            if (is_numeric($v)) {
                $sum = ($sum ?? 0) + (int)round((float)$v * $part['factor']);
            }
        }
        return $sum;
    }

    /** "Left front " of "Left front Remaining Hours": the zone, part or element in front of the part's name */
    private static function namePrefix(array $cap, ThinQNaming $naming): string
    {
        $name = (string)($cap['name'] ?? '');
        $label = $naming->t(ThinQNaming::label((string)($cap['property'] ?? ''), 'timer'));
        return ($label !== '' && str_ends_with($name, $label)) ? substr($name, 0, -strlen($label)) : '';
    }

    /** @param array<string, array<string, mixed>> $caps */
    private static function put(array &$caps, array $cap): void
    {
        if (!isset($caps[$cap['ident']])) {
            $caps[$cap['ident']] = $cap + ['legacyIdent' => null];
        }
    }
}
