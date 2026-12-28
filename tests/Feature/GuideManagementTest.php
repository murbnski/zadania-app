<?php

namespace Tests\Feature;

use App\Models\GuideCategory;
use App\Models\GuideItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class GuideManagementTest extends TestCase
{
    use RefreshDatabase;

    private const YOUTUBE = 'https://www.youtube.com/embed/M7lc1UVf-VE';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    private function actingWith(string ...$permissions): void
    {
        $this->actingAs(User::factory()->withPermissions(...$permissions)->create());
    }

    private function category(string $name = 'Kategoria'): GuideCategory
    {
        return GuideCategory::firstOrCreate(['name' => $name]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function form(array $data): array
    {
        return $data + ['title' => 'Materiał', 'category_id' => $this->category()->id];
    }

    public function test_whole_flow_from_adding_to_reading(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/cmp-guide/categories', ['name' => 'Kategoria'])->assertRedirect('/cmp-guide/categories');

        foreach ([
            'pdf' => ['source' => 'file', 'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
            'video' => ['source' => 'file', 'file' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4')],
            'file' => ['source' => 'file', 'file' => UploadedFile::fake()->create('a.zip', 10, 'application/zip')],
            'youtube' => ['source' => 'link', 'link' => self::YOUTUBE],
            'link' => ['source' => 'link', 'link' => 'https://example.com/strona'],
        ] as $type => $data) {
            $this->post('/cmp-guide/media', $this->form(['title' => "Materiał {$type}"] + $data))
                ->assertSessionHasNoErrors()
                ->assertRedirect('/cmp-guide/media');
            $this->assertDatabaseHas('guide_items', ['title' => "Materiał {$type}", 'type' => $type]);
        }

        $this->get('/cmp-guide/media')->assertOk()->assertSee('Materiał pdf');

        $this->actingWith('guide:view');
        $this->get('/cmp-guide')->assertOk()
            ->assertSee('Kategoria (5)')
            ->assertSee('https://www.youtube.com/watch?v=M7lc1UVf-VE')
            ->assertSee('https://img.youtube.com/vi/M7lc1UVf-VE/hqdefault.jpg')
            ->assertDontSee('Zarządzanie');
        $this->get('/cmp-guide/'.GuideItem::firstWhere('type', 'pdf')->id.'/file')->assertOk();

        $this->actingWith();
        $this->get('/cmp-guide')->assertForbidden();
    }

    public function test_each_action_needs_its_own_permission(): void
    {
        $category = $this->category();
        $item = $category->items()->create(['title' => 'Stary', 'type' => 'link', 'link' => 'https://example.com']);

        $this->actingWith('guide:view', 'guide:add', 'guide:delete');
        $this->get('/cmp-guide/media')->assertForbidden();
        $this->get('/cmp-guide/categories')->assertForbidden();

        $this->actingWith('guide:view', 'guide:edit');
        $this->get('/cmp-guide')->assertSee('Zarządzanie mediami')->assertSee('Zarządzanie kategoriami');
        $this->get('/cmp-guide/media')->assertOk()->assertDontSee('Dodaj materiał')->assertDontSee('Usuń');
        $this->get('/cmp-guide/categories')->assertOk()->assertDontSee('Dodaj kategorię')->assertDontSee('Usuń');

        foreach (['media' => $item, 'categories' => $category] as $section => $model) {
            $this->get("/cmp-guide/{$section}/create")->assertForbidden();
            $this->post("/cmp-guide/{$section}", [])->assertForbidden();
            $this->get("/cmp-guide/{$section}/{$model->id}/edit")->assertOk();
            $this->delete("/cmp-guide/{$section}/{$model->id}")->assertForbidden();
        }

        $this->assertModelExists($item);
    }

    public function test_nothing_can_be_changed_without_edit_permission(): void
    {
        $category = $this->category();
        $item = $category->items()->create(['title' => 'Stary', 'type' => 'link', 'link' => 'https://example.com']);
        $data = $this->form(['name' => 'Nowa', 'title' => 'Nowy', 'source' => 'link', 'link' => 'https://example.com']);

        $this->actingWith('guide:view', 'guide:add', 'guide:delete');

        foreach (['media' => $item, 'categories' => $category] as $section => $model) {
            $this->post("/cmp-guide/{$section}", $data)->assertForbidden();
            $this->put("/cmp-guide/{$section}/{$model->id}", $data)->assertForbidden();
            $this->delete("/cmp-guide/{$section}/{$model->id}")->assertForbidden();
        }

        $this->assertSame(['Stary'], GuideItem::pluck('title')->all());
        $this->assertSame(['Kategoria'], GuideCategory::pluck('name')->all());
    }

    public function test_forms_return_errors_as_json_for_the_modal(): void
    {
        $item = $this->category()->items()->create(['title' => 'A', 'type' => 'link', 'link' => 'https://example.com']);
        $this->actingAs(User::factory()->admin()->create());

        foreach (['postJson' => '', 'putJson' => "/{$item->id}"] as $method => $path) {
            $this->{$method}("/cmp-guide/media{$path}", ['source' => 'link'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['title' => 'Pole tytuł jest wymagane.', 'category_id', 'link']);
        }

        foreach (['postJson' => '', 'putJson' => "/{$item->category_id}"] as $method => $path) {
            $this->{$method}("/cmp-guide/categories{$path}", ['name' => ''])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['name' => 'Pole nazwa jest wymagane.']);
        }
    }

    public function test_category_names_are_required_and_unique(): void
    {
        $category = $this->category();
        $this->actingAs(User::factory()->admin()->create());

        $this->post('/cmp-guide/categories', ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Pole nazwa jest wymagane.']);
        $this->post('/cmp-guide/categories', ['name' => 'Kategoria'])->assertSessionHasErrors('name');
        $this->put("/cmp-guide/categories/{$category->id}", ['name' => 'Kategoria'])->assertSessionHasNoErrors();
        $this->put("/cmp-guide/categories/{$category->id}", ['name' => 'Nowa']);
        $this->assertSame('Nowa', $category->refresh()->name);
    }

    public function test_deleting_a_category_removes_items_and_files_used_only_there(): void
    {
        $disk = Storage::disk('local');
        $disk->put('guide/own.pdf', 'a');
        $disk->put('guide/own.jpg', 'a');
        $disk->put('guide/shared.pdf', 'a');
        $category = $this->category();
        $category->items()->create(['title' => 'A', 'type' => 'pdf', 'file_path' => 'guide/own.pdf', 'thumbnail' => 'guide/own.jpg']);
        $category->items()->create(['title' => 'B', 'type' => 'pdf', 'file_path' => 'guide/shared.pdf']);
        $this->category('Inna')->items()->create(['title' => 'C', 'type' => 'pdf', 'file_path' => 'guide/shared.pdf']);
        $this->actingAs(User::factory()->admin()->create());

        $this->delete("/cmp-guide/categories/{$category->id}")->assertRedirect('/cmp-guide/categories');

        $this->assertModelMissing($category);
        $this->assertDatabaseCount('guide_items', 1);
        $disk->assertMissing(['guide/own.pdf', 'guide/own.jpg']);
        $disk->assertExists('guide/shared.pdf');
    }

    public function test_editing_keeps_or_replaces_the_file(): void
    {
        $disk = Storage::disk('local');
        $disk->put('guide/old.pdf', 'a');
        $item = $this->category()->items()->create(['title' => 'A', 'type' => 'pdf', 'file_path' => 'guide/old.pdf']);
        $this->actingAs(User::factory()->admin()->create());

        $this->put("/cmp-guide/media/{$item->id}", $this->form(['title' => 'B', 'source' => 'file']))->assertSessionHasNoErrors();
        $this->assertSame(['B', 'guide/old.pdf'], [$item->refresh()->title, $item->file_path]);

        $this->put("/cmp-guide/media/{$item->id}", $this->form([
            'source' => 'file',
            'file' => UploadedFile::fake()->create('nowy.webm', 10, 'video/webm'),
            'thumbnail' => UploadedFile::fake()->create('a.png', 10, 'image/png'),
        ]))->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertSame('video', $item->type->value);
        $disk->assertMissing('guide/old.pdf');
        $disk->assertExists([$item->file_path, $item->thumbnail]);

        $file = $item->file_path;
        $this->put("/cmp-guide/media/{$item->id}", $this->form(['source' => 'link', 'link' => self::YOUTUBE]))->assertSessionHasNoErrors();
        $this->assertNull($item->refresh()->file_path);
        $this->assertSame('youtube', $item->type->value);
        $disk->assertMissing($file);

        $thumbnail = $item->thumbnail;
        $this->delete("/cmp-guide/media/{$item->id}")->assertRedirect('/cmp-guide/media');
        $this->assertModelMissing($item);
        $disk->assertMissing($thumbnail);
    }

    public function test_invalid_links_and_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([
            'https://www.youtube.com/watch?v=M7lc1UVf-VE',
            'https://youtu.be/M7lc1UVf-VE',
            'https://www.youtube.com/embed/zly',
            'javascript:alert(1)',
            '',
        ] as $link) {
            $this->post('/cmp-guide/media', $this->form(['source' => 'link', 'link' => $link]))->assertSessionHasErrors('link');
        }

        foreach ([
            UploadedFile::fake()->create('a.php', 1, 'application/pdf'),
            UploadedFile::fake()->create('a.pdf', 1, 'text/html'),
            UploadedFile::fake()->create('a.pdf', 204801, 'application/pdf'),
            null,
        ] as $file) {
            $this->post('/cmp-guide/media', $this->form(['source' => 'file', 'file' => $file]))->assertSessionHasErrors('file');
        }

        $this->post('/cmp-guide/media', $this->form([
            'title' => str_repeat('a', 151),
            'category_id' => 999,
            'source' => 'link',
            'link' => 'https://example.com',
            'thumbnail' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml'),
        ]))->assertSessionHasErrors(['title', 'category_id', 'thumbnail']);

        $this->assertDatabaseCount('guide_items', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_file_type_is_recognised_from_the_real_content(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach (['instrukcja.pdf' => 'pdf', 'film.mp4' => 'video', 'lista.csv' => 'file'] as $sample => $type) {
            $this->post('/cmp-guide/media', $this->form([
                'title' => $sample,
                'source' => 'file',
                'file' => $this->sample($sample, $sample),
                'thumbnail' => $this->sample('start.jpg', 'a.jpg'),
            ]))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('guide_items', ['title' => $sample, 'type' => $type]);
        }

        foreach (['lista.csv' => 'a.pdf', 'instrukcja.pdf' => 'a.mp4', 'film.mp4' => 'a.zip'] as $sample => $name) {
            $this->post('/cmp-guide/media', $this->form(['source' => 'file', 'file' => $this->sample($sample, $name)]))
                ->assertSessionHasErrors(['file' => 'Zawartość pliku nie zgadza się z jego rozszerzeniem.']);
        }

        $this->post('/cmp-guide/media', $this->form([
            'source' => 'link',
            'link' => 'https://example.com',
            'thumbnail' => $this->sample('instrukcja.pdf', 'a.jpg'),
        ]))->assertSessionHasErrors('thumbnail');

        $this->assertDatabaseCount('guide_items', 3);
        $this->assertCount(6, Storage::disk('local')->allFiles());
    }

    public function test_replacing_a_thumbnail_removes_the_old_one(): void
    {
        $disk = Storage::disk('local');
        $disk->put('guide/old.jpg', 'a');
        $item = $this->category()->items()->create([
            'title' => 'A', 'type' => 'link', 'link' => 'https://example.com', 'thumbnail' => 'guide/old.jpg',
        ]);
        $this->actingAs(User::factory()->admin()->create());

        $this->put("/cmp-guide/media/{$item->id}", $this->form([
            'source' => 'link',
            'link' => 'https://example.com',
            'thumbnail' => $this->sample('start.jpg', 'nowa.jpg'),
        ]))->assertSessionHasNoErrors();

        $this->assertNotSame('guide/old.jpg', $item->refresh()->thumbnail);
        $this->assertSame([$item->thumbnail], $disk->allFiles());
    }

    public function test_file_used_by_another_item_is_kept(): void
    {
        $disk = Storage::disk('local');
        $disk->put('guide/shared.pdf', 'a');
        [$edited, $deleted, $last] = array_map(
            fn (string $title) => $this->category()->items()->create(['title' => $title, 'type' => 'pdf', 'file_path' => 'guide/shared.pdf']),
            ['A', 'B', 'C'],
        );
        $this->actingAs(User::factory()->admin()->create());

        $this->put("/cmp-guide/media/{$edited->id}", $this->form(['source' => 'link', 'link' => 'https://example.com']))
            ->assertSessionHasNoErrors();
        $this->delete("/cmp-guide/media/{$deleted->id}");
        $disk->assertExists('guide/shared.pdf');

        $this->delete("/cmp-guide/media/{$last->id}");
        $disk->assertMissing('guide/shared.pdf');
    }

    public function test_failed_save_leaves_no_new_files_and_keeps_the_old_ones(): void
    {
        $disk = Storage::disk('local');
        $disk->put('guide/old.pdf', 'a');
        $item = $this->category()->items()->create(['title' => 'A', 'type' => 'pdf', 'file_path' => 'guide/old.pdf']);
        $this->actingAs(User::factory()->admin()->create());
        GuideItem::saving(fn () => throw new RuntimeException('Database error'));

        foreach (['post' => '', 'put' => "/{$item->id}"] as $method => $path) {
            $this->{$method}("/cmp-guide/media{$path}", $this->form([
                'source' => 'file',
                'file' => $this->sample('instrukcja.pdf', 'nowy.pdf'),
                'thumbnail' => $this->sample('start.jpg', 'nowa.jpg'),
            ]))->assertServerError();

            $this->assertSame(['guide/old.pdf'], $disk->allFiles());
        }

        $this->assertSame('guide/old.pdf', $item->refresh()->file_path);
    }

    /**
     * A real file, unlike UploadedFile::fake(), which reports the type it was told to.
     */
    private function sample(string $file, string $name): UploadedFile
    {
        return new UploadedFile(database_path("seeders/files/guide/{$file}"), $name, test: true);
    }
}
