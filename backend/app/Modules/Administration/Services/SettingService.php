<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Models\SettingModel;

final class SettingService
{
    public function __construct(private readonly SettingModel $settings, private readonly AuditService $audit)
    {
    }

    public static function create(): self
    {
        return new self(model(SettingModel::class), AuditService::create());
    }

    public function get(Setting $setting): mixed
    {
        return $this->settings->values()[$setting->value]['value'] ?? $setting->default();
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $values = $this->settings->values();

        return array_map(static fn (Setting $setting): array => [
            'key'         => $setting->value,
            'description' => $setting->description(),
            'value'       => $values[$setting->value]['value'] ?? $setting->default(),
            'updated_at'  => $values[$setting->value]['updated_at'] ?? null,
        ], Setting::cases());
    }

    public function change(Setting $setting, mixed $value): void
    {
        $before = $this->get($setting);

        $this->settings->store($setting->value, $value, $setting->description(), $setting->isPublic(), service('authContext')->idOrNull());
        $this->audit->record('setting.updated', 'setting', null, ['key' => $setting->value, 'value' => $before], ['key' => $setting->value, 'value' => $value]);
    }
}
