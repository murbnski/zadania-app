<?php

namespace Tests\Feature;

use App\Models\GuideCategory;
use App\Models\GuideItem;
use App\Models\User;
use Database\Seeders\GuideSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function actingAsReader(): void
    {
        $this->actingAs(User::factory()->withPermissions('guide:view')->create());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function item(array $attributes): GuideItem
    {
        return GuideCategory::firstOrCreate(['name' => 'Kategoria'])
            ->items()
            ->create($attributes + ['title' => 'Materiał']);
    }

    public function test_guide_and_its_files_require_view_permission(): void
    {
        Storage::disk('local')->put('guide/a.pdf', '%PDF-1.4');
        $item = $this->item(['type' => 'pdf', 'file_path' => 'guide/a.pdf', 'thumbnail' => 'guide/a.pdf']);
        $pages = ['/cmp-guide', "/cmp-guide/{$item->id}/file"];
        $thumbnail = "/cmp-guide/{$item->id}/thumbnail";

        foreach ($pages as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        $this->get($thumbnail)->assertUnauthorized();

        $this->actingAs(User::factory()->create());

        foreach ([...$pages, $thumbnail] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function partsOfAPage(): array
    {
        return [
            'thumbnail' => ['thumbnail', []],
            'film in the player' => ['file', ['Sec-Fetch-Dest' => 'video']],
        ];
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('partsOfAPage')]
    public function test_login_does_not_open_a_part_of_a_page_requested_by_a_guest(string $path, array $headers): void
    {
        $item = $this->item(['type' => 'video', 'file_path' => 'guide/a.mp4', 'thumbnail' => 'guide/a.jpg']);
        $user = User::factory()->create(['password' => 'Haslo123!']);

        $this->get("/cmp-guide/{$item->id}/{$path}", $headers)->assertUnauthorized();

        $this->post('/login', ['email' => $user->email, 'password' => 'Haslo123!'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_categories_are_sorted_and_empty_ones_hidden(): void
    {
        foreach (['Zdrowie' => 2, 'Administracja' => 1, 'Pusta' => 0] as $name => $count) {
            $category = GuideCategory::create(['name' => $name]);

            for ($i = 0; $i < $count; $i++) {
                $category->items()->create(['title' => "Materiał $i", 'type' => 'link', 'link' => 'https://example.com']);
            }
        }

        $this->actingAsReader();

        $this->get('/cmp-guide')->assertOk()
            ->assertSeeInOrder(['Administracja (1)', 'Zdrowie (2)'])
            ->assertDontSee('Pusta');
    }

    public function test_empty_guide_shows_a_message(): void
    {
        $this->actingAsReader();

        $this->get('/cmp-guide')->assertOk()->assertSee('Nie ma jeszcze żadnych materiałów.');
    }

    public function test_only_http_links_are_rendered(): void
    {
        $this->item(['type' => 'link', 'link' => 'https://example.com/strona']);
        $this->item(['type' => 'link', 'link' => 'javascript:alert(1)']);
        $this->actingAsReader();

        $this->get('/cmp-guide')
            ->assertSee('href="https://example.com/strona"', false)
            ->assertDontSee('javascript:alert');
    }

    public function test_pdf_opens_in_the_browser_and_other_files_are_downloaded(): void
    {
        Storage::disk('local')->put('guide/a.pdf', '%PDF-1.4');
        Storage::disk('local')->put('guide/strona.html', '<script>alert(1)</script>');
        $pdf = $this->item(['type' => 'pdf', 'file_path' => 'guide/a.pdf']);
        $file = $this->item(['type' => 'file', 'title' => 'Mój plik', 'file_path' => 'guide/strona.html']);
        $this->actingAsReader();

        $this->get("/cmp-guide/{$pdf->id}/file")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderMissing('Content-Disposition');
        $this->get("/cmp-guide/{$file->id}/file")->assertOk()->assertDownload('moj-plik.html');
    }

    public function test_title_without_letters_still_gives_a_file_name(): void
    {
        Storage::disk('local')->put('guide/a.csv', 'a');
        $file = $this->item(['type' => 'file', 'title' => '???', 'file_path' => 'guide/a.csv']);
        $this->actingAsReader();

        $this->get("/cmp-guide/{$file->id}/file")->assertOk()->assertDownload('material.csv');
    }

    public function test_video_supports_seeking(): void
    {
        Storage::disk('local')->put('guide/film.mp4', '0123456789');
        $video = $this->item(['type' => 'video', 'file_path' => 'guide/film.mp4']);
        $this->actingAsReader();

        $this->get("/cmp-guide/{$video->id}/file", ['Range' => 'bytes=2-5'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 2-5/10');
    }

    public function test_missing_files_and_external_items_return_not_found(): void
    {
        $missing = $this->item(['type' => 'pdf', 'file_path' => 'guide/brak.pdf']);
        $link = $this->item(['type' => 'link', 'link' => 'https://example.com']);
        $this->actingAsReader();

        $this->get("/cmp-guide/{$missing->id}/file")->assertNotFound();
        $this->get("/cmp-guide/{$missing->id}/thumbnail")->assertNotFound();
        $this->get("/cmp-guide/{$link->id}/file")->assertNotFound();
    }

    public function test_seeder_adds_working_samples_once(): void
    {
        $this->seed(GuideSeeder::class);
        $this->seed(GuideSeeder::class);

        $this->assertDatabaseCount('guide_categories', 3);
        $this->assertDatabaseCount('guide_items', 11);
        $this->actingAsReader();
        $this->get('/cmp-guide')->assertOk()->assertSee('Pierwsze kroki (6)');

        foreach (GuideItem::whereNotNull('file_path')->get() as $item) {
            $this->get("/cmp-guide/{$item->id}/file")->assertOk();
        }
    }

    public function test_user_content_is_escaped(): void
    {
        $category = GuideCategory::factory()->create(['name' => '<script>alert("kategoria")</script>']);
        GuideItem::factory()->for($category, 'category')->create([
            'title' => '<script>alert("tytuł")</script>',
            'description' => '<script>alert("opis")</script>',
            // Only videos show the description.
            'type' => 'video',
            'file_path' => 'guide/film.mp4',
        ]);
        $this->actingAs(User::factory()->admin()->create());

        foreach (['/cmp-guide', '/cmp-guide/media', '/cmp-guide/categories'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('<script>alert("kategoria")</script>')
                ->assertDontSee('<script>alert(', false);
        }

        $this->get('/cmp-guide')->assertSee('<script>alert("tytuł")</script>')->assertSee('<script>alert("opis")</script>');
    }

    public function test_own_thumbnail_is_shown_instead_of_the_youtube_one(): void
    {
        $image = file_get_contents(database_path('seeders/files/guide/start.jpg'));
        Storage::disk('local')->put('guide/a.jpg', $image);
        $item = GuideItem::factory()->create([
            'type' => 'youtube',
            'link' => 'https://www.youtube.com/embed/M7lc1UVf-VE',
            'thumbnail' => 'guide/a.jpg',
        ]);
        $this->actingAsReader();

        $this->get('/cmp-guide')->assertOk()
            ->assertSee("/cmp-guide/{$item->id}/thumbnail")
            ->assertDontSee('img.youtube.com');

        $response = $this->get("/cmp-guide/{$item->id}/thumbnail")->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($image, $response->streamedContent());
    }
}
