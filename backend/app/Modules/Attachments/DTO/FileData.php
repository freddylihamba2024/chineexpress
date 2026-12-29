<?php

namespace App\Modules\Attachments\DTO;

use App\OpenApi\Shape;

#[Shape('File', ['id' => 'int', 'name' => 'string', 'mime_type' => 'string', 'size_bytes' => 'int', 'url' => 'string', 'created_at' => 'datetime'])]
final class FileData
{
    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function from(array $row): array
    {
        return [
            'id'         => (int) $row['id'],
            'name'       => $row['original_name'],
            'mime_type'  => $row['mime_type'],
            'size_bytes' => (int) $row['size_bytes'],
            'url'        => self::url((int) $row['id']),
            'created_at' => $row['created_at'],
        ];
    }

    /**
     * Le nom d'origine peut contenir le nom du client.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public static function forPartner(array $row): array
    {
        return ['name' => self::neutralName($row)] + self::from($row);
    }

    /** @param array<string, mixed> $row */
    public static function neutralName(array $row): string
    {
        return "document-{$row['id']}." . pathinfo($row['storage_path'], PATHINFO_EXTENSION);
    }

    public static function url(int $id): string
    {
        return "/api/v1/files/{$id}";
    }
}
