<?php

namespace Tests\Unit;

use App\Models\GuideItem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GuideItemTest extends TestCase
{
    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function youtubeLinks(): array
    {
        return [
            'embed link' => ['https://www.youtube.com/embed/M7lc1UVf-VE', 'M7lc1UVf-VE'],
            'embed link with parameters' => ['https://www.youtube.com/embed/M7lc1UVf-VE?start=30&rel=0', 'M7lc1UVf-VE'],
            'id with an underscore' => ['https://www.youtube.com/embed/a_b-c_d-e_f', 'a_b-c_d-e_f'],
            'id too short' => ['https://www.youtube.com/embed/M7lc1UVf-V', null],
            'id too long' => ['https://www.youtube.com/embed/M7lc1UVf-VEE', null],
            'id with a forbidden character' => ['https://www.youtube.com/embed/M7lc1UVf"VE', null],
            'http instead of https' => ['http://www.youtube.com/embed/M7lc1UVf-VE', null],
            'regular video page' => ['https://www.youtube.com/watch?v=M7lc1UVf-VE', null],
            'similar domain' => ['https://www.youtube.com.example.com/embed/M7lc1UVf-VE', null],
            'youtube address inside another one' => ['https://example.com/https://www.youtube.com/embed/M7lc1UVf-VE', null],
            'path after the id' => ['https://www.youtube.com/embed/M7lc1UVf-VE/inne', null],
            'new line at the end' => ["https://www.youtube.com/embed/M7lc1UVf-VE\n", null],
            'empty link' => ['', null],
            'no link' => [null, null],
        ];
    }

    #[DataProvider('youtubeLinks')]
    public function test_youtube_id_is_read_only_from_embed_links(?string $link, ?string $id): void
    {
        $this->assertSame($id, GuideItem::youtubeId($link));
    }

    /**
     * @return array<string, array{array<string, string>, string|null}>
     */
    public static function urls(): array
    {
        return [
            'youtube opens the regular video page' => [
                ['type' => 'youtube', 'link' => 'https://www.youtube.com/embed/M7lc1UVf-VE'],
                'https://www.youtube.com/watch?v=M7lc1UVf-VE',
            ],
            'https link' => [['type' => 'link', 'link' => 'https://example.com/a?b=1'], 'https://example.com/a?b=1'],
            'http link' => [['type' => 'link', 'link' => 'http://example.com'], 'http://example.com'],
            'javascript link' => [['type' => 'link', 'link' => 'javascript:alert(1)'], null],
            'link of another scheme' => [['type' => 'link', 'link' => 'ftp://example.com/a.pdf'], null],
            'link type without a link' => [['type' => 'link'], null],
            'file type without a file' => [['type' => 'pdf'], null],
        ];
    }

    /**
     * @param  array<string, string>  $attributes
     */
    #[DataProvider('urls')]
    public function test_card_leads_only_to_safe_addresses(array $attributes, ?string $url): void
    {
        $this->assertSame($url, (new GuideItem($attributes))->url);
    }

    public function test_only_youtube_items_get_a_thumbnail_from_youtube(): void
    {
        $link = 'https://www.youtube.com/embed/M7lc1UVf-VE';

        $this->assertSame(
            'https://img.youtube.com/vi/M7lc1UVf-VE/hqdefault.jpg',
            (new GuideItem(['type' => 'youtube', 'link' => $link]))->thumbnail_url,
        );
        $this->assertNull((new GuideItem(['type' => 'link', 'link' => $link]))->thumbnail_url);
        $this->assertNull((new GuideItem(['type' => 'youtube', 'link' => 'https://example.com']))->thumbnail_url);
    }
}
