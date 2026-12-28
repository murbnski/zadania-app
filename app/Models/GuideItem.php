<?php

namespace App\Models;

use App\Enums\GuideItemType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GuideItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['category_id', 'title', 'description', 'type', 'link', 'thumbnail', 'file_path'];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'type' => GuideItemType::class,
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(GuideCategory::class, 'category_id');
    }

    /**
     * The video ID from a https://www.youtube.com/embed/VIDEO_ID link.
     */
    public static function youtubeId(?string $link): ?string
    {
        return preg_match('~^https://www\.youtube\.com/embed/([A-Za-z0-9_-]{11})(?:\?[^\s]*)?$~D', (string) $link, $matches)
            ? $matches[1]
            : null;
    }

    /**
     * Where the card leads. Only http(s) links are allowed, so "javascript:" never reaches the page.
     *
     * @return Attribute<string|null, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->type->isExternal()) {
                return $this->file_path ? route('cmp.file', $this) : null;
            }

            // Embed pages work only inside a frame, so a new tab gets the regular video page.
            if ($id = self::youtubeId($this->link)) {
                return "https://www.youtube.com/watch?v={$id}";
            }

            return Str::isUrl((string) $this->link, ['http', 'https']) ? $this->link : null;
        });
    }

    /**
     * YouTube videos without their own thumbnail use the one from YouTube.
     *
     * @return Attribute<string|null, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->thumbnail) {
                // The version makes browsers load a replaced thumbnail.
                return route('cmp.thumbnail', [$this, 'v' => $this->updated_at?->timestamp]);
            }

            $id = $this->type === GuideItemType::Youtube ? self::youtubeId($this->link) : null;

            return $id ? "https://img.youtube.com/vi/{$id}/hqdefault.jpg" : null;
        });
    }
}
