<?php

namespace Database\Factories;

use App\Enums\GuideItemType;
use App\Models\GuideCategory;
use App\Models\GuideItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuideItem>
 */
class GuideItemFactory extends Factory
{
    /**
     * A link, because it needs no file on the disk.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => GuideCategory::factory(),
            'title' => fake()->sentence(3),
            'type' => GuideItemType::Link,
            'link' => 'https://example.com',
        ];
    }
}
