<?php

namespace App\Http\Requests;

use App\Models\GuideItem;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveGuideItemRequest extends FormRequest
{
    /**
     * Allowed extensions with the content types they may contain.
     */
    public const FILE_TYPES = [
        'pdf' => ['application/pdf'],
        'mp4' => ['video/mp4', 'video/x-m4v'],
        'webm' => ['video/webm'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
        'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
        'ppt' => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'csv' => ['text/csv', 'text/plain', 'application/csv'],
        'txt' => ['text/plain'],
        'zip' => ['application/zip'],
    ];

    public const THUMBNAIL_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $item = $this->route('item');
        $thumbnails = implode(',', self::THUMBNAIL_TYPES);

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:guide_categories,id'],
            'thumbnail' => ['bail', 'nullable', 'file', "extensions:{$thumbnails}", "mimes:{$thumbnails}", 'max:5120'],
            'source' => ['required', 'in:link,file'],
            'link' => ['exclude_unless:source,link', 'bail', 'required', 'string', 'max:2048', 'url:http,https', $this->youtubeEmbed(...)],
            'file' => [
                'exclude_unless:source,file',
                'bail',
                // An edited item keeps its file when no new one is sent.
                Rule::requiredIf(! $item?->file_path),
                'nullable',
                'file',
                'extensions:'.implode(',', array_keys(self::FILE_TYPES)),
                'max:204800',
                $this->contentMatchesExtension(...),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'thumbnail.extensions' => 'Miniaturka musi mieć jedno z rozszerzeń: :values.',
            'file.extensions' => 'Plik musi mieć jedno z rozszerzeń: :values.',
            'thumbnail.max' => 'Miniaturka może mieć najwyżej 5 MB.',
            'file.max' => 'Plik może mieć najwyżej 200 MB.',
            'thumbnail.uploaded' => 'Nie udało się przesłać miniaturki. Może mieć najwyżej 5 MB.',
            'file.uploaded' => 'Nie udało się przesłać pliku. Może mieć najwyżej 200 MB.',
        ];
    }

    private function youtubeEmbed(string $attribute, mixed $value, Closure $fail): void
    {
        $host = Str::lower((string) parse_url($value, PHP_URL_HOST));
        $isYoutube = Str::is(['youtube.com', '*.youtube.com', 'youtu.be', '*.youtube-nocookie.com', 'youtube-nocookie.com'], $host);

        if ($isYoutube && GuideItem::youtubeId($value) === null) {
            $fail('Link YouTube musi mieć format https://www.youtube.com/embed/VIDEO_ID.');
        }
    }

    private function contentMatchesExtension(string $attribute, mixed $value, Closure $fail): void
    {
        /** @var UploadedFile $value */
        $allowed = self::FILE_TYPES[Str::lower($value->getClientOriginalExtension())] ?? [];

        if (! in_array($value->getMimeType(), $allowed, true)) {
            $fail('Zawartość pliku nie zgadza się z jego rozszerzeniem.');
        }
    }
}
