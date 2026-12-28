<?php

namespace Tests\Unit;

use App\Enums\GuideItemType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GuideItemTypeTest extends TestCase
{
    /**
     * @return array<string, array{string, GuideItemType}>
     */
    public static function extensions(): array
    {
        return [
            'pdf' => ['pdf', GuideItemType::Pdf],
            'upper case pdf' => ['PDF', GuideItemType::Pdf],
            'mp4' => ['mp4', GuideItemType::Video],
            'mixed case webm' => ['WebM', GuideItemType::Video],
            'docx' => ['docx', GuideItemType::File],
            'zip' => ['zip', GuideItemType::File],
        ];
    }

    #[DataProvider('extensions')]
    public function test_type_is_chosen_from_the_extension(string $extension, GuideItemType $type): void
    {
        $this->assertSame($type, GuideItemType::fromExtension($extension));
    }

    public function test_type_is_chosen_from_the_link(): void
    {
        $this->assertSame(GuideItemType::Youtube, GuideItemType::fromLink('https://www.youtube.com/embed/M7lc1UVf-VE'));
        $this->assertSame(GuideItemType::Link, GuideItemType::fromLink('https://example.com'));
    }
}
