<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveGuideCategoryRequest;
use App\Models\GuideCategory;
use App\Support\GuideStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GuideCategoryController extends Controller
{
    public function index(): View
    {
        return view('cmp.categories.index', [
            'categories' => GuideCategory::withCount('items')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('cmp.categories.form', ['category' => new GuideCategory]);
    }

    public function store(SaveGuideCategoryRequest $request): RedirectResponse
    {
        $category = GuideCategory::create($request->validated());

        return redirect()->route('cmp.categories.index')->with('status', "Dodano kategorię: {$category->name}.");
    }

    public function edit(GuideCategory $category): View
    {
        return view('cmp.categories.form', ['category' => $category]);
    }

    public function update(SaveGuideCategoryRequest $request, GuideCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('cmp.categories.index')->with('status', "Zapisano kategorię: {$category->name}.");
    }

    /**
     * Deletes the category with all its items and their files.
     */
    public function destroy(GuideCategory $category, GuideStorage $storage): RedirectResponse
    {
        $paths = DB::transaction(function () use ($category) {
            $items = $category->items()->lockForUpdate()->get(['id', 'file_path', 'thumbnail']);

            $category->items()->whereKey($items->modelKeys())->delete();
            $category->delete();

            return [...$items->pluck('file_path'), ...$items->pluck('thumbnail')];
        });

        $storage->deleteUnused($paths);

        return redirect()->route('cmp.categories.index')->with('status', "Usunięto kategorię: {$category->name}.");
    }
}
