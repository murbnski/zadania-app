<?php

namespace Database\Seeders;

use App\Models\GuideCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class GuideSeeder extends Seeder
{
    /**
     * Sample categories and items of every type. Running it again adds only what is missing.
     */
    public function run(): void
    {
        foreach (File::files(database_path('seeders/files/guide')) as $file) {
            Storage::disk('local')->put("guide/samples/{$file->getFilename()}", $file->getContents());
        }

        $samples = 'guide/samples';

        $categories = [
            'Pierwsze kroki' => [
                ['title' => 'Witamy w firmie', 'type' => 'video', 'file_path' => "$samples/film.mp4", 'thumbnail' => "$samples/film.jpg", 'description' => 'Krótki film dla nowych pracowników.'],
                ['title' => 'Instrukcja dla nowego pracownika', 'type' => 'pdf', 'file_path' => "$samples/instrukcja.pdf", 'thumbnail' => "$samples/start.jpg"],
                ['title' => 'Lista obecności – szablon', 'type' => 'file', 'file_path' => "$samples/lista.csv"],
                ['title' => 'Portal pacjent.gov.pl', 'type' => 'link', 'link' => 'https://pacjent.gov.pl'],
                ['title' => 'Jak korzystać z intranetu i gdzie szukać najważniejszych materiałów, formularzy oraz kontaktów', 'type' => 'pdf', 'file_path' => "$samples/instrukcja.pdf"],
                ['title' => 'Kanał YouTube Ministerstwa Zdrowia', 'type' => 'youtube', 'link' => 'https://www.youtube.com/@MinisterstwoZdrowiaRP'],
            ],
            'Bezpieczeństwo danych' => [
                ['title' => 'Zasady ochrony danych', 'type' => 'pdf', 'file_path' => "$samples/instrukcja.pdf", 'thumbnail' => "$samples/bezpieczenstwo.jpg"],
                ['title' => 'Urząd Ochrony Danych Osobowych', 'type' => 'link', 'link' => 'https://uodo.gov.pl'],
            ],
            'Obsługa systemów' => [
                ['title' => 'Film instruktażowy', 'type' => 'video', 'file_path' => "$samples/film.mp4"],
                ['title' => 'Portal gabinet.gov.pl', 'type' => 'link', 'link' => 'https://gabinet.gov.pl'],
                ['title' => 'Szablon zgłoszenia', 'type' => 'file', 'file_path' => "$samples/lista.csv"],
            ],
        ];

        foreach ($categories as $name => $items) {
            $category = GuideCategory::firstOrCreate(['name' => $name]);

            foreach ($items as $item) {
                $category->items()->firstOrCreate(['title' => $item['title']], $item);
            }
        }
    }
}
