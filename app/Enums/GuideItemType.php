<?php

namespace App\Enums;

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

    /**
     * Links lead to other sites, the remaining types are files stored by the application.
     */
    public function isExternal(): bool
    {
        return $this === self::Youtube || $this === self::Link;
    }
}
