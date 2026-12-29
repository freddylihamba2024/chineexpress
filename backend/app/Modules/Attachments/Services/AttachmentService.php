<?php

namespace App\Modules\Attachments\Services;

use App\Exceptions\ApiException;
use App\Libraries\CurrentUser;
use App\Libraries\FileStore;
use App\Modules\Attachments\DTO\FileData;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Models\AttachmentModel;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Fichiers privés joints aux demandes, paiements, achats, livraisons et conversations. */
final class AttachmentService
{
    public function __construct(private readonly AttachmentModel $files)
    {
    }

    public static function create(): self
    {
        return new self(model(AttachmentModel::class));
    }

    /**
     * L'appelant a déjà vérifié le droit d'écriture sur l'objet.
     *
     * @return array<string, mixed>
     */
    public function attach(UploadedFile $file, AttachedTo $type, int $entityId, Visibility $visibility, int $uploadedBy): array
    {
        $id = $this->files->record(FileStore::savePrivate($file, $type->value) + [
            'entity_type' => $type->value,
            'entity_id'   => $entityId,
            'visibility'  => $visibility->value,
            'uploaded_by' => $uploadedBy,
        ]);

        return FileData::from($this->files->findFile($id));
    }

    /** @return list<array<string, mixed>> */
    public function forStaff(AttachedTo $type, int $entityId): array
    {
        return array_map(FileData::from(...), $this->files->listFor($type, [$entityId], array_column(Visibility::cases(), 'value')));
    }

    /** @return list<array<string, mixed>> */
    public function forCustomer(AttachedTo $type, int $entityId): array
    {
        return array_map(FileData::from(...), $this->files->listFor($type, [$entityId], [Visibility::Customer->value]));
    }

    /** @return list<array<string, mixed>> */
    public function forPartner(AttachedTo $type, int $entityId): array
    {
        return array_map(FileData::forPartner(...), $this->files->listFor($type, [$entityId], self::partnerVisibilities($type)));
    }

    /** @return array{path: string, mime_type: string, name: string} */
    public function open(int $id, CurrentUser $user): array
    {
        $file = $this->files->findFile($id);

        // Même réponse que le fichier soit absent ou interdit.
        if ($file === null || ($name = $this->readableName($file, $user)) === null || ! is_file(FileStore::privatePath($file['storage_path']))) {
            throw ApiException::notFound('Fichier introuvable.');
        }

        return ['path' => FileStore::privatePath($file['storage_path']), 'mime_type' => $file['mime_type'], 'name' => $name];
    }

    /**
     * @param array<string, mixed> $file
     *
     * @return string|null Nom à afficher, ou null si l'accès est refusé
     */
    private function readableName(array $file, CurrentUser $user): ?string
    {
        $type     = AttachedTo::from($file['entity_type']);
        $entityId = (int) $file['entity_id'];

        if ($user->can($type->permission())) {
            return $file['original_name'];
        }

        if ($file['visibility'] === Visibility::Customer->value && $this->files->customerOf($type, $entityId) === $user->id) {
            return $file['original_name'];
        }

        if (in_array($file['visibility'], self::partnerVisibilities($type), true) && $this->files->partnerOf($type, $entityId) === $user->id) {
            return FileData::neutralName($file);
        }

        return null;
    }

    /** @return list<string> Les photos jointes à une demande sont utiles au partenaire qui la traite */
    private static function partnerVisibilities(AttachedTo $type): array
    {
        return $type === AttachedTo::Inquiry
            ? [Visibility::Partner->value, Visibility::Customer->value]
            : [Visibility::Partner->value];
    }
}
