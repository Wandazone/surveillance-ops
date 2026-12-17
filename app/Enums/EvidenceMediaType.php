<?php

namespace App\Enums;

enum EvidenceMediaType: string
{
    case IMAGE = 'image';
    case VIDEO = 'video';

    public function label(): string
    {
        return match ($this) {
            self::IMAGE => 'Photo',
            self::VIDEO => 'Video',
        };
    }

    /**
     * @return list<string>
     */
    public static function allowedExtensions(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov', 'webm', 'mkv', 'avi'];
    }

    /**
     * @return list<string>
     */
    public static function imageExtensions(): array
    {
        return ['jpg', 'jpeg', 'png', 'webp'];
    }

    /**
     * @return list<string>
     */
    public static function videoExtensions(): array
    {
        return ['mp4', 'mov', 'webm', 'mkv', 'avi'];
    }

    /**
     * @return list<string>
     */
    public static function allowedMimeTypes(): array
    {
        return [
            'image/jpeg',
            'image/png',
            'image/webp',
            'video/mp4',
            'video/quicktime',
            'video/webm',
            'video/x-matroska',
            'video/x-msvideo',
            'video/avi',
            'video/msvideo',
            'application/octet-stream', // fallback only when extension is a whitelisted video container
        ];
    }

    public static function fromMimeAndExtension(string $mimeType, string $extension): ?self
    {
        $mime = strtolower(trim($mimeType));
        $ext = strtolower(ltrim(trim($extension), '.'));

        if (in_array($ext, self::imageExtensions(), true) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return self::IMAGE;
        }

        if (
            in_array($ext, self::videoExtensions(), true)
            && in_array($mime, ['video/mp4', 'video/quicktime', 'video/webm', 'video/x-matroska', 'video/x-msvideo', 'video/avi', 'video/msvideo', 'application/octet-stream'], true)
        ) {
            return self::VIDEO;
        }

        return null;
    }
}
