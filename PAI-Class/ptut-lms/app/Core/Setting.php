<?php

declare(strict_types=1);

namespace App\Core;

class Setting
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $doc = Database::instance()->findOne('settings', ['key' => $key]);
        return $doc['value'] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $db = Database::instance();
        $doc = $db->findOne('settings', ['key' => $key]);
        if ($doc) {
            $id = $doc['_id'] ?? $doc['id'] ?? null;
            if ($id !== null) {
                $db->updateById('settings', $id, ['$set' => ['value' => $value]]);
            }
        } else {
            $db->insert('settings', ['key' => $key, 'value' => $value]);
        }
    }

    public static function all(): array
    {
        $db = Database::instance();
        $docs = $db->find('settings');
        $out = [];
        foreach ($docs as $doc) {
            $out[$doc['key']] = $doc['value'];
        }
        return $out;
    }

    public static function university(): array
    {
        return self::get('university', [
            'name' => 'PAI Class',
            'shortName' => 'PAI Class',
            'logo' => '',
            'address' => '2-KM Khayaban-e-Jinnah, Johar Town, Lahore, Punjab, Pakistan',
            'contactEmail' => 'info@ptut.edu.pk',
            'phone' => '+92-42-35290500',
            'website' => 'https://ptut.edu.pk',
            'session' => 'Fall 2026',
        ]);
    }
}
