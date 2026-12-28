---
name: testing-best-practices
description: "Zasady pisania i przeglądu testów w tym intranecie (PHPUnit, Laravel). Użyj przy dodawaniu lub zmianie testów, przy każdej zmianie kodu, która wymaga testu, oraz przy ocenie, czego w testach brakuje."
license: MIT
---

# Testy

Skrót skilla `testing-best-practices` (Laravel, licencja MIT) z repozytorium `coollabsio/coolify`, commit `02aff23`, dostosowany do PHPUnit i tego projektu.

Najpierw przeczytaj testy obok i trzymaj się ich układu. Nie przepisuj ani nie usuwaj istniejących testów bez prośby użytkownika. Nie dodawaj nowych paczek do testów bez jego zgody.

## Co testować

- Testuj zachowanie widoczne dla użytkownika, a nie budowę kodu. Test ma przejść po zmianie kodu, która nie zmienia zachowania.
- Każda zmieniona decyzja w kodzie (warunek, walidacja, uprawnienie, obliczenie) ma test.
- Każdy test wykrywa inny błąd. Zanim go dodasz, nazwij błąd, który złapie.
- Nie testuj samego Laravela. Konfiguracja z tego projektu (rzutowania, scope'y, reguły) to nasz kod.
- Zacznij od testu w `tests/Feature`. `tests/Unit` jest dla logiki bez frameworka.
- Gdy test odkryje błąd w kodzie, zgłoś go. Nie dopasowuj testu do błędu.

## Nazwy i układ

- Klasa PHPUnit, metoda `test_...` po angielsku. Nazwa podaje wynik i warunek: `test_login_unlocks_after_a_minute`, nie `test_login_works`.
- Trzy części: przygotowanie, działanie, sprawdzenie.
- Ta sama treść dla wielu wartości: `#[DataProvider]` z nazwanymi przypadkami. Pętla nie wskaże, który przypadek zawiódł.

## Dane

- Każdy test sam tworzy swoje rekordy, przez fabryki: `User::factory()->admin()`, `->inactive()`, `->withPermissions('guide:view')`, `GuideCategory::factory()`, `GuideItem::factory()`.
- Nowy model dostaje fabrykę. Znaczący stan nazwij metodą fabryki.
- Twórz tylko rekordy potrzebne w teście.

## Sprawdzenia

- Przy zapisie sprawdź odpowiedź **i** bazę, a przy plikach także dysk.
- Przy odmowie i błędzie sprawdź, że nic się nie zmieniło.
- Używaj nazwanych asercji: `assertForbidden()`, `assertModelMissing()`, `assertSessionHasErrors()`.
- `assertSee()` łącz z `assertOk()`, bo strona błędu też może zawierać szukany tekst.
- Oczekiwaną wartość wpisz wprost. Nie licz jej tym samym kodem, który testujesz.
- Sprawdzaj polską treść komunikatu, który widzi użytkownik.

## Co sprawdzić dla trasy

- gość: przekierowanie na `/login`, w API 401,
- brak uprawnienia: 403 dla wyświetlenia i dla zapisu,
- błędne dane: komunikat, a dla formularza w modalu także 422 przez `postJson()` lub `putJson()`,
- poprawne dane: odpowiedź i baza.

Pełną tabelę reguł policy testuj wprost na policy (wzór: `UserPolicyTest`). W teście trasy wystarczy jedna odmowa, która pokazuje, że trasa z niej korzysta.

## Bezpieczeństwo

- Każde wyświetlane pole od użytkownika: `<script>` ma być zamienione na tekst (wzór: `test_user_content_is_escaped`).
- Pole, którego użytkownik nie może ustawić (np. `role`), wysłane w żądaniu, nie ma skutku.
- Sortowanie i filtry z adresu: nieznana wartość nie trafia do zapytania.
- Laravel wyłącza ochronę CSRF w testach, więc jej brak nie wyjdzie w zwykłym teście.

## Czas, pliki i sieć

- Czas zmieniaj przez `$this->travel()`, `travelTo()` lub `freezeTime()`. Bez `sleep()`.
- Pliki: `Storage::fake('local')`. `UploadedFile::fake()` podaje typ zadeklarowany, więc zgodność zawartości testuj prawdziwym plikiem.
- `tests/TestCase.php` blokuje zapytania klienta HTTP Laravela. Dla nowej integracji podaj w `Http::fake()` konkretny adres.
- Atrapy tylko dla tego, co wychodzi poza aplikację. Bazy nie zastępuj atrapą.
- `Exceptions::fake()` tylko w teście, który sprawdza zgłoszony wyjątek.

## Przeglądarka

- Testy Playwright są w `tests/Browser` i sprawdzają tylko to, czego nie pokaże test Feature: modale, slider, wideo, klawiaturę, widok na telefonie.
- Importuj `test` i `expect` z `support.js`. Każdy błąd JavaScriptu na stronie kończy wtedy test.
- Elementy wybieraj po roli i nazwie, nie po klasach CSS. Czekaj na stan (`await expect(...)`), nie przez określony czas.
- Testy mają wspólną bazę, więc nazwy twórz przez `unique()`.

## Na koniec

- Upewnij się, że nowy test nie przechodzi, gdy zepsujesz sprawdzany kod. Potem przywróć kod.
- Test przechodzi sam i w całym zestawie, w dowolnej kolejności.
- Uruchom najpierw zmienione testy (`php artisan test --filter=...`), potem cały zestaw i Pint. Jeśli nie możesz, napisz to i podaj komendy.
