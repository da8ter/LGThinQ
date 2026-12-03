<?php

declare(strict_types=1);

require_once __DIR__ . '/CapabilityDerivedTimes.php';

/**
 * CapabilityVarManager
 *
 * Extracted from CapabilityEngine: value-reading, value-writing, and array-index helpers.
 * These are pure utility methods that do not depend on IPSModule instance methods.
 */
class CapabilityVarManager
{
    /** @param Closure $setValue the module's SetValue (ident, value), see ThinQValue::write */
    public function __construct(
        private array $flatProfile,
        private array $flatStatus,
        private Closure $setValue
    ) {}

    /**
     * Read value using 'read' section from descriptor: an element of a list selected by 'where', a
     * zone of a zone list, or a source path; mapped through valueMap (case-insensitive) if given.
     * @param array<string, mixed> $cap
     * @param array<string, mixed> $flat
     */
    public function readValue(array $cap, array $flat)
    {
        $read = $cap['read'] ?? null;
        if (!is_array($read)) return null;
        $v = null;
        if (isset($read['derived']) && is_array($read['derived'])) {
            return CapabilityDerivedTimes::read($read['derived'], fn(array $part) => $this->readValue(['read' => $part], $flat));
        }
        if (isset($read['array']) && is_array($read['array'])) {
            $cfg = $read['array'];
            $container = (string)($cfg['container'] ?? '');
            $path = (string)($cfg['path'] ?? '');
            $where = is_array($cfg['where'] ?? null) ? $cfg['where'] : [];
            if ($container !== '' && $path !== '') {
                $flatSrc = $this->flatStatus ?: $this->flatProfile;
                $idx = $this->findArrayIndex($flatSrc, $container, $where);
                $v = $idx !== null ? $this->getFromFlat($flatSrc, $container . '.' . $idx . '.' . $path) : null;
            }
        } elseif (isset($read['zone']) && is_array($read['zone'])) {
            $v = $this->readZone($flat, (string)($read['zone']['name'] ?? ''), (string)($read['zone']['path'] ?? ''));
        } else {
            foreach (is_array($read['sources'] ?? null) ? $read['sources'] : [] as $p) {
                $v = $this->getFromFlat($flat, (string)$p);
                if ($v !== null) {
                    break;
                }
            }
        }
        $map = is_array($read['valueMap'] ?? null) ? array_change_key_case($read['valueMap'], CASE_UPPER) : null;
        return ($v !== null && $map !== null && array_key_exists(strtoupper((string)$v), $map)) ? $map[strtoupper((string)$v)] : $v;
    }

    /** Value of $path in the zone named $zone: a zone list ("0.location.locationName") or a single reported zone. */
    private function readZone(array $flat, string $zone, string $path)
    {
        if (($flat['location.locationName'] ?? null) === $zone) {
            return $flat[$path] ?? null;
        }
        foreach ($flat as $key => $value) {
            if ($value === $zone && preg_match('/^(\d+)\.location\.locationName$/', (string)$key, $m) === 1) {
                return $flat[$m[1] . '.' . $path] ?? null;
            }
        }
        return null;
    }

    public function getFromFlat(array $flat, string $path)
    {
        return $flat[$path] ?? null;
    }

    /** Writes a status value by the variable's actual type (ThinQValue::write). */
    public function setValueByType(int $vid, array $cap, $val): void
    {
        ThinQValue::write($vid, $val, $this->setValue);
    }

    /** A value for a command, by the capability's type; numbers as ThinQValue::forCommand. */
    public function convertValueForType(array $cap, $value)
    {
        return match (strtoupper((string)($cap['type'] ?? 'string'))) {
            'BOOLEAN' => (bool)$value,
            'INTEGER' => (int)round((float)$value),
            'FLOAT'   => ThinQValue::forCommand($value),
            default   => (string)$value
        };
    }

    /**
     * Find min/max/step for a resource.property from the flattened profile.
     * @return array{min?:float,max?:float,step?:float}|null
     */
    public function findRangeFromProfile(string $resource, string $property): ?array
    {
        $min = null; $max = null; $step = null;
        $suffixes = [
            'min' => '.' . $property . '.value.w.min',
            'max' => '.' . $property . '.value.w.max',
            'step' => '.' . $property . '.value.w.step'
        ];
        foreach ($this->flatProfile as $k => $v) {
            if (strpos($k, $resource) === false) continue;
            if (strpos($k, 'property.') === false) continue;
            foreach ($suffixes as $kind => $suf) {
                $lenS = strlen($suf);
                $lenK = strlen($k);
                if ($lenK >= $lenS && substr($k, -$lenS) === $suf) {
                    if ($kind === 'min' && is_numeric($v)) { $min = (float)$v; }
                    if ($kind === 'max' && is_numeric($v)) { $max = (float)$v; }
                    if ($kind === 'step' && is_numeric($v)) { $step = (float)$v; }
                }
            }
            if ($min !== null && $max !== null && $step !== null) {
                break;
            }
        }
        if ($min === null && $max === null && $step === null) return null;
        $out = [];
        if ($min !== null) $out['min'] = $min;
        if ($max !== null) $out['max'] = $max;
        if ($step !== null) $out['step'] = $step;
        return $out;
    }

    /**
     * Find array index inside flattened structure for a container using where conditions.
     */
    public function findArrayIndex(array $flat, string $container, array $where): ?int
    {
        $indices = $this->collectArrayIndices($flat, $container);
        foreach ($indices as $i) {
            $ok = true;
            foreach ($where as $k => $v) {
                $cur = $flat[$container . '.' . $i . '.' . (string)$k] ?? null;
                if ((string)$cur !== (string)$v) { $ok = false; break; }
            }
            if ($ok) return $i;
        }
        return null;
    }

    /** Collect existing numeric indices for keys that start with container."index". */
    public function collectArrayIndices(array $flat, string $container): array
    {
        $set = [];
        $prefix = $container . '.';
        foreach ($flat as $k => $_) {
            if (strpos($k, $prefix) !== 0) continue;
            $rest = substr($k, strlen($prefix));
            $pos = strpos($rest, '.');
            if ($pos === false) continue;
            $idxStr = substr($rest, 0, $pos);
            if (ctype_digit($idxStr)) {
                $set[(int)$idxStr] = true;
            }
        }
        $out = array_keys($set);
        sort($out);
        return $out;
    }
}
