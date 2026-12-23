<?php

namespace App\Support;

use App\Models\GuideItem;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Guide files on the private disk, available only through GuideController.
 */
class GuideStorage
{
    public function disk(): Filesystem
    {
        return Storage::disk('local');
    }

    /**
     * Save an upload under a random name. The extension must be validated earlier.
     */
    public function put(UploadedFile $file, string $directory): string
    {
        $name = Str::random(40).'.'.Str::lower($file->getClientOriginalExtension());
        $path = $file->storeAs("guide/{$directory}", $name, ['disk' => 'local']);

        return $path ?: throw new RuntimeException('The guide file could not be saved.');
    }

    /**
     * Delete files that no item uses any more. Call it after the items are saved or deleted.
     *
     * @param  iterable<int, string|null>  $paths
     */
    public function deleteUnused(iterable $paths): void
    {
        foreach (collect($paths)->filter()->unique() as $path) {
            if (GuideItem::where('file_path', $path)->orWhere('thumbnail', $path)->doesntExist()) {
                $this->disk()->delete($path);
            }
        }
    }
}
