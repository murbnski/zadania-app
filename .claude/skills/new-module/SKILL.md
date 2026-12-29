---
name: new-module
description: "Kroki dodania nowego modułu do intranetu (np. zadania, aktualności, dokumenty): uprawnienia modul:akcja, migracja, trasy, widoki, menu, modale i testy. Użyj, gdy użytkownik prosi o nowy moduł, sekcję lub zakładkę w menu albo o nowe uprawnienia."
---

# Nowy moduł

Przykład dla modułu `tasks` („Zadania”). Wzorem jest poradnik CMP: `GuideItemController`, `resources/views/cmp`, `GuideManagementTest`.

Pracuj na gałęzi `feature/...` od aktualnego `main`. Stosuj też skille `laravel-best-practices` i `security-checklist`.

## 1. Uprawnienia

- Dodaj `case Tasks = 'tasks';` i polską nazwę w `label()` w `app/Enums/Module.php`.
- W nowej migracji wstaw wiersze do `permissions` (`module`, `action`, `label`), tylko dla akcji, które moduł ma: `view`, `add`, `edit`, `delete`. Seeder nie działa na produkcji, więc nie może tego robić.
- Enum i migrację wdrażaj razem. Automatyczne wycofanie jest wtedy bezpieczne, bo nikt nie ma jeszcze nowych uprawnień.
- Zanim usuniesz moduł z enuma, w osobnym, wcześniejszym wdrożeniu usuń migracją jego wiersze z `permissions`. Inaczej osoby z tym uprawnieniem dostaną błąd 500, a administrator nie otworzy `/permissions`.
- W `down()` usuń tylko wiersze tego modułu.

Ekran `/permissions` pokaże moduł sam. Administrator ma dostęp od razu, pozostali po nadaniu uprawnień.

## 2. Dane

- Tabele z jawnym `constrained('nazwa_tabeli')` i świadomie wybranym zachowaniem przy usuwaniu.
- Nie zmieniaj migracji, które są już na `main`.
- Migracje pisz według skilla `laravel-migration-safety`.
- Zapis przez FormRequest z polskimi nazwami pól w `lang/pl/validation.php`.

## 3. Trasy

Adresy po angielsku, teksty po polsku:

```php
Route::middleware('can:tasks:view')->prefix('tasks')->name('tasks.')->controller(TaskController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/create', 'create')->middleware('can:tasks:add')->name('create');
    Route::post('/', 'store')->middleware('can:tasks:add')->name('store');
    Route::get('/{task}/edit', 'edit')->middleware('can:tasks:edit')->name('edit');
    Route::put('/{task}', 'update')->middleware('can:tasks:edit')->name('update');
    Route::delete('/{task}', 'destroy')->middleware('can:tasks:delete')->name('destroy');
});
```

## 4. Widoki

- Layout `<x-layouts.app title="Zadania">` i gotowe komponenty: `card`, `button`, `link-button`, `input`, `select`, `textarea`.
- Menu w `components/layouts/app.blade.php` i kafelek w `home.blade.php`, oba tylko przy `tasks:view`.
- Przyciski w `@can('tasks:add')`, `@can('tasks:edit')` i `@can('tasks:delete')`.
- Formularz ma własną stronę, a w modalu otwiera go link z `data-form-dialog` i `<x-form-dialog />` na liście. „Anuluj” ma `data-close`.
- Usuwanie przez `<x-delete-button>`, bez `confirm()` przeglądarki.
- Kolory z `tailwind.config.js` (`primary`, `ink`, `muted`, `line`, `page`), bez trybu ciemnego.

## 5. Testy

Stosuj skill `testing-best-practices`. Klasa PHPUnit w `tests/Feature`, użytkownicy przez `User::factory()->withPermissions('tasks:view')`:

- gość trafia na `/login`, osoba bez `tasks:view` dostaje 403,
- każda akcja zapisu bez swojego uprawnienia daje 403,
- menu i przyciski widać tylko przy odpowiednim uprawnieniu,
- poprawny zapis, błędy walidacji i usuwanie.

## 6. Na koniec

- `npm run build`, potem testy i Pint w kontenerze (uruchamia je użytkownik, jeśli nie masz dostępu do Dockera).
- Podaj listę plików, komendy i to, czego nie sprawdzono.
- Commit tylko na prośbę użytkownika.
