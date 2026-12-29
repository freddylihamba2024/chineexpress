<?php

namespace App\Modules\Administration\Models;

use App\Models\BaseModel;

class SettingModel extends BaseModel
{
    protected $table = 'system_settings';

    /** @return array<string, array{value: mixed, updated_at: string}> */
    public function values(): array
    {
        $values = [];

        foreach ($this->db->query('SELECT setting_key, setting_value, updated_at FROM system_settings')->getResultArray() as $row) {
            $values[$row['setting_key']] = ['value' => json_decode($row['setting_value'], true), 'updated_at' => $row['updated_at']];
        }

        return $values;
    }

    public function store(string $key, mixed $value, string $description, bool $public, ?int $userId): void
    {
        $this->db->query(
            'INSERT INTO system_settings (setting_key, setting_value, description, is_public, updated_by) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), description = VALUES(description), is_public = VALUES(is_public), updated_by = VALUES(updated_by)',
            [$key, json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $description, $public ? 1 : 0, $userId],
        );
    }
}
