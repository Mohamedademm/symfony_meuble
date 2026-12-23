<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Stocke les images de meubles dans public/uploads/meubles sous un nom aléatoire. */
class ImageUploader
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/meubles')]
        private readonly string $targetDir,
    ) {
    }

    public function upload(UploadedFile $file): string
    {
        // Extension déduite du contenu (pas du nom envoyé par le client).
        $ext = $file->guessExtension() ?: 'bin';
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $file->move($this->targetDir, $name);

        return $name;
    }

    /** Supprime un fichier uploadé ; ignore les URL externes et les noms suspects. */
    public function remove(?string $image): void
    {
        if ($image === null || !preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,4}$/', $image)) {
            return;
        }
        $path = $this->targetDir . '/' . $image;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
