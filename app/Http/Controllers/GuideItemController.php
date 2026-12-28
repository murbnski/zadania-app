<?php

namespace App\Http\Controllers;

use App\Enums\GuideItemType;
use App\Http\Requests\SaveGuideItemRequest;
use App\Models\GuideCategory;
use App\Models\GuideItem;
use App\Support\GuideStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class GuideItemController extends Controller
{
    public function __construct(private readonly GuideStorage $storage) {}

    public function index(): View
    {
        return view('cmp.media.index', [
            'items' => GuideItem::with('category')->latest()->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return $this->form(new GuideItem);
    }

    public function store(SaveGuideItemRequest $request): RedirectResponse
    {
        $item = $this->save($request, new GuideItem);

        return redirect()->route('cmp.media.index')->with('status', "Dodano materiał: {$item->title}.");
    }

    public function edit(GuideItem $item): View
    {
        return $this->form($item);
    }

    public function update(SaveGuideItemRequest $request, GuideItem $item): RedirectResponse
    {
        $this->save($request, $item);

        return redirect()->route('cmp.media.index')->with('status', "Zapisano materiał: {$item->title}.");
    }

    public function destroy(GuideItem $item): RedirectResponse
    {
        $item->delete();
        $this->storage->deleteUnused([$item->file_path, $item->thumbnail]);

        return redirect()->route('cmp.media.index')->with('status', "Usunięto materiał: {$item->title}.");
    }

    private function form(GuideItem $item): View
    {
        return view('cmp.media.form', [
            'item' => $item,
            'categories' => GuideCategory::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    private function save(SaveGuideItemRequest $request, GuideItem $item): GuideItem
    {
        $previous = [$item->file_path, $item->thumbnail];
        $uploaded = [];

        $item->fill($request->safe(['title', 'description', 'category_id']));

        try {
            if ($request->validated('source') === 'link') {
                $link = $request->validated('link');
                $item->fill(['type' => GuideItemType::fromLink($link), 'link' => $link, 'file_path' => null]);
            } elseif ($file = $request->validated('file')) {
                $item->fill([
                    'type' => GuideItemType::fromExtension($file->getClientOriginalExtension()),
                    'link' => null,
                    'file_path' => $uploaded[] = $this->storage->put($file, 'files'),
                ]);
            }

            if ($thumbnail = $request->validated('thumbnail')) {
                $item->thumbnail = $uploaded[] = $this->storage->put($thumbnail, 'thumbnails');
            }

            $item->save();
        } catch (Throwable $e) {
            // No item points to the new files, so nothing else would ever delete them.
            $this->storage->disk()->delete($uploaded);

            throw $e;
        }

        // Replaced files are checked against saved items, so the current ones stay.
        $this->storage->deleteUnused($previous);

        return $item;
    }
}
