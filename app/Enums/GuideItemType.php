<?php

namespace App\Enums;

use App\Models\GuideItem;

enum GuideItemType: string
{
    case Video = 'video';
    case Youtube = 'youtube';
    case Pdf = 'pdf';
    case Link = 'link';
    case File = 'file';

    public function label(): string
    {
        return match ($this) {
            self::Video => 'Film',
            self::Youtube => 'YouTube',
            self::Pdf => 'PDF',
            self::Link => 'Link',
            self::File => 'Plik do pobrania',
        };
    }

    public static function fromLink(string $link): self
    {
        return GuideItem::youtubeId($link) === null ? self::Link : self::Youtube;
    }

    public static function fromExtension(string $extension): self
    {
        return match (strtolower($extension)) {
            'pdf' => self::Pdf,
            'mp4', 'webm' => self::Video,
            default => self::File,
        };
    }

    /**
     * Links lead to other sites, the remaining types are files stored by the application.
     */
    public function isExternal(): bool
    {
        return $this === self::Youtube || $this === self::Link;
    }
}
