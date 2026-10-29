<?php

final class ImageUpload
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const FORMATS = [
        IMAGETYPE_JPEG => ['mime' => 'image/jpeg', 'extension' => 'jpg'],
        IMAGETYPE_PNG => ['mime' => 'image/png', 'extension' => 'png'],
        IMAGETYPE_WEBP => ['mime' => 'image/webp', 'extension' => 'webp'],
    ];

    public static function store(array $upload, string $prefix): string
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !isset($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])
            || ($upload['size'] ?? 0) < 1 || $upload['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException('La imagen no es válida o supera 5 MB.');
        }

        $details = @getimagesize($upload['tmp_name']);
        $type = is_array($details) ? ($details[2] ?? null) : null;
        if (!isset(self::FORMATS[$type])) {
            throw new InvalidArgumentException('Solo se permiten imágenes JPG, PNG o WebP.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        if ($mime !== self::FORMATS[$type]['mime']) {
            throw new InvalidArgumentException('El contenido de la imagen no coincide con su formato.');
        }

        $filename = 'assets/img/' . $prefix . '_' . bin2hex(random_bytes(16)) . '.' . self::FORMATS[$type]['extension'];
        if (!move_uploaded_file($upload['tmp_name'], PUBLIC_PATH . '/' . $filename)) {
            throw new RuntimeException('No se pudo guardar la imagen.');
        }
        return $filename;
    }
}
