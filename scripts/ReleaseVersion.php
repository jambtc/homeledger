<?php

declare(strict_types=1);

namespace app\scripts;

use InvalidArgumentException;

final class ReleaseVersion
{
    public static function bumpType(array $labels): string
    {
        $types = [];
        foreach ($labels as $label) {
            $name = $label['name'] ?? '';
            if (!is_string($name) || !str_starts_with($name, 'release:')) continue;
            $type = substr($name, strlen('release:'));
            if (!in_array($type, ['patch', 'minor', 'major'], true)) {
                throw new InvalidArgumentException('Unsupported release label.');
            }
            $types[$type] = true;
        }
        if (count($types) > 1) throw new InvalidArgumentException('Choose only one release label.');
        return array_key_first($types) ?? 'patch';
    }

    public static function next(string $current, string $type, bool $currentTagged): string
    {
        if (!preg_match('/^v([1-9][0-9]{0,5})\.(0|[1-9][0-9]{0,5})\.(0|[1-9][0-9]{0,5})$/D', $current, $parts)
            || !in_array($type, ['patch', 'minor', 'major'], true)) {
            throw new InvalidArgumentException('Invalid release version or increment.');
        }
        // Bootstrap the new numbering without consulting the legacy v27.* tags.
        if (!$currentTagged) {
            if ($current === 'v1.27.0') return $current;
            throw new InvalidArgumentException('The current release tag is missing.');
        }
        [$major, $minor, $patch] = array_map('intval', array_slice($parts, 1));
        if ($type === 'major') return 'v' . ($major + 1) . '.0.0';
        if ($type === 'minor') return 'v' . $major . '.' . ($minor + 1) . '.0';
        return 'v' . $major . '.' . $minor . '.' . ($patch + 1);
    }
}
