<?php

namespace App\Http\Controllers;

use App\Enums\GuideItemType;
use App\Models\GuideCategory;
use App\Models\GuideItem;
use App\Support\GuideStorage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuideController extends Controller
{
    public function __construct(private readonly GuideStorage $storage) {}

    public function index(): View
    {
        return view('cmp.index', [
            'categories' => GuideCategory::has('items')
                ->with(['items' => fn ($query) => $query->latest()->latest('id')])
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Videos and PDFs open in the browser, everything else is always downloaded.
     */
    public function file(GuideItem $item): BinaryFileResponse
    {
        abort_if($item->type->isExternal(), 404);

        $path = $this->path($item->file_path);

        return match ($item->type) {
            GuideItemType::Pdf => $this->inline($path, ['Content-Type' => 'application/pdf']),
            GuideItemType::Video => $this->inline($path),
            default => response()
                ->download($path, (Str::slug($item->title) ?: 'material').'.'.pathinfo($path, PATHINFO_EXTENSION))
                ->setPrivate(),
        };
    }

    public function thumbnail(GuideItem $item): BinaryFileResponse
    {
        return $this->inline($this->path($item->thumbnail));
    }

    /**
     * BinaryFileResponse supports range requests, which video seeking needs.
     *
     * @param  array<string, string>  $headers
     */
    private function inline(string $path, array $headers = []): BinaryFileResponse
    {
        return response()
            ->file($path, $headers + ['X-Content-Type-Options' => 'nosniff'])
            ->setPrivate();
    }

    private function path(?string $path): string
    {
        $disk = $this->storage->disk();

        abort_unless($path && $disk->exists($path), 404);

        return $disk->path($path);
    }
}
