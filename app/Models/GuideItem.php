<?php

namespace App\Models;

use App\Enums\GuideItemType;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GuideItem extends Model
{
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
     * Where the card leads. Only http(s) links are allowed, so "javascript:" never reaches the page.
     *
     * @return Attribute<string|null, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            ! $this->type->isExternal() => $this->file_path ? route('cmp.file', $this) : null,
            Str::isUrl((string) $this->link, ['http', 'https']) => $this->link,
            default => null,
        });
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn () => $this->thumbnail ? route('cmp.thumbnail', $this) : null);
    }
}
