<?php

namespace App\Libraries;

use App\Exceptions\ApiException;
use CodeIgniter\HTTP\Files\UploadedFile;
use finfo;
use RuntimeException;

/** Contrôle puis enregistre un fichier reçu, sous un nom aléatoire. */
final class FileStore
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    private const IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private const DOCUMENTS = self::IMAGES + ['application/pdf' => 'pdf'];

    /**
     * Fichier privé, servi seulement par l'API après contrôle d'accès.
     *
     * @return array{storage_path: string, mime_type: string, size_bytes: int, original_name: string}
     */
    public static function savePrivate(UploadedFile $file, string $folder): array
    {
        return self::save($file, WRITEPATH . 'uploads/', "{$folder}/" . gmdate('Y/m'), self::DOCUMENTS, 2400);
    }

    /** @return string Adresse publique de l'image */
    public static function savePublicImage(UploadedFile $file, string $folder): string
    {
        return '/media/' . self::save($file, FCPATH . 'media/', $folder, self::IMAGES, 1600)['storage_path'];
    }

    /**
     * Image reçue autrement que par un formulaire, soumise aux mêmes contrôles.
     *
     * @return string Adresse publique de l'image
     */
    public static function savePublicImageContent(string $content, string $folder): string
    {
        $temp = (string) tempnam(sys_get_temp_dir(), 'img');

        try {
            file_put_contents($temp, $content);
            $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($temp);

            return '/media/' . self::store($temp, $mime, FCPATH . 'media/', $folder, self::IMAGES, 1600)['storage_path'];
        } finally {
            unlink($temp);
        }
    }

    public static function privatePath(string $storagePath): string
    {
        return WRITEPATH . 'uploads/' . $storagePath;
    }

    public static function deletePublicImage(string $url): void
    {
        if (($path = self::publicImagePath($url)) !== null) {
            @unlink($path);
        }
    }

    /** @return string|null Fichier d'une image publique, ou null si elle est hébergée ailleurs */
    public static function publicImagePath(string $url): ?string
    {
        return preg_match('#^/media/([a-z]+/[a-f0-9]{32}\.(jpg|png|webp))$#', $url, $match) === 1 ? FCPATH . 'media/' . $match[1] : null;
    }

    /**
     * @param array<string, string> $allowed Type réel => extension
     *
     * @return array{storage_path: string, mime_type: string, size_bytes: int, original_name: string}
     */
    private static function save(UploadedFile $file, string $root, string $folder, array $allowed, int $maxSide): array
    {
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file->getSize() > self::MAX_BYTES) {
            throw ApiException::validation(['file' => 'Fichier trop lourd : 8 Mo au plus.']);
        }

        if (! $file->isValid()) {
            throw ApiException::validation(['file' => "Le fichier n'a pas été reçu correctement."]);
        }

        // Type lu dans le contenu, jamais celui annoncé par le navigateur.
        return self::store($file->getTempName(), $file->getMimeType(), $root, $folder, $allowed, $maxSide) + [
            'original_name' => mb_substr((string) preg_replace('/[\x00-\x1F\x7F\/\\\\]+/u', '', $file->getClientName()), 0, 255) ?: 'document',
        ];
    }

    /**
     * @param array<string, string> $allowed Type réel => extension
     *
     * @return array{storage_path: string, mime_type: string, size_bytes: int}
     */
    private static function store(string $temp, string $mime, string $root, string $folder, array $allowed, int $maxSide): array
    {
        if (! isset($allowed[$mime])) {
            throw ApiException::validation(['file' => 'Format refusé. Acceptés : ' . strtoupper(implode(', ', array_unique($allowed))) . '.']);
        }

        $content = isset(self::IMAGES[$mime])
            ? ImageCleaner::clean($temp, $mime, $maxSide)
            : (string) file_get_contents($temp);
        $path = $folder . '/' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

        if (! is_dir($root . $folder) && ! @mkdir($root . $folder, 0o755, true) && ! is_dir($root . $folder)) {
            throw new RuntimeException("Dossier d'envoi non accessible en écriture : {$folder}");
        }

        if (@file_put_contents($root . $path, $content) === false) {
            throw new RuntimeException("Écriture du fichier impossible : {$folder}");
        }

        return [
            'storage_path' => $path,
            'mime_type'    => $mime,
            'size_bytes'   => strlen($content),
        ];
    }
}
