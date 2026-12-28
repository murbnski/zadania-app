---
name: laravel-owasp-security
description: "Audyt bezpieczeństwa całej aplikacji lub modułu według OWASP Top 10:2025. Użyj, gdy użytkownik prosi o audyt bezpieczeństwa, sprawdzenie OWASP, szukanie podatności lub ocenę, czy aplikacja jest bezpieczna. Do pojedynczej zmiany wystarczy security-checklist."
---

<!--
Source: https://github.com/AsyrafHussin/agent-skills, skills/laravel-owasp-security,
commit a57920e5dc3d460335677758a92ec7da0f5bb862, MIT License (see LICENSE).
Shortened, translated and adapted: Blade instead of React and Inertia, PHPUnit instead of Pest.
-->

# Audyt OWASP Top 10:2025

Audyt tylko czyta kod i kończy się raportem. Poprawki wprowadzaj, gdy użytkownik o nie poprosi.

## Zasady

- Nie czytaj `.env`, `.env.*` ani `~/.ssh`. Jeśli trafisz na sekret w repo, podaj plik i linię, nigdy wartość.
- Nie sprawdzaj niczego na produkcji, prawdziwych kontach ani cudzych usługach.
- Lista poniżej mówi, gdzie szukać. Niespełniony punkt to trop, a nie podatność.
- Zasady tego projektu są w `security-checklist`, a przykłady kodu w `laravel-best-practices/rules/security.md`. Workflowy sprawdza `gha-security-review`.

## Przebieg

1. Ustal zakres: cała aplikacja, moduł albo zmiana. Zapisz commit.
2. Wypisz trasy, middleware, policy, FormRequesty, modele i miejsca zapisu plików.
3. Przejdź listę. Każdy trop sprawdź w kodzie do końca, od trasy do zapytania lub widoku.
4. Spróbuj obalić każdy trop: middleware w `bootstrap/app.php`, `can:` na trasie, policy, `authorize()` w FormRequest, zakres zapytania.
5. To, co zostało, udowodnij testem i opisz w raporcie.

## Lista

**A01 Kontrola dostępu**
- Każda trasa ma `auth`, `active` i uprawnienie modułu. Każdy zapis sprawdza je osobno.
- Zmiana ID w adresie lub formularzu nie daje dostępu do cudzego rekordu ani pliku.
- Użytkownik nie podniesie własnych uprawnień i nie przejmie konta administratora.
- CSRF działa na każdym zapisie. Żaden zapis nie idzie przez GET.
- Serwer nie pobiera adresów podanych przez użytkownika (SSRF). Przekierowania nie prowadzą pod adres z żądania.

**A02 Konfiguracja**
- Tryb debugowania, konta testowe i narzędzia deweloperskie nie działają na produkcji.
- Baza i Redis nie są dostępne z zewnątrz.
- Ciasteczko sesji ma `HttpOnly`, `SameSite` i na HTTPS `Secure`. CORS nie wpuszcza każdej domeny.
- Nagłówki: CSP, `X-Frame-Options` lub `frame-ancestors`, `X-Content-Type-Options`, `Referrer-Policy`, HSTS.

**A03 Zależności**
- `composer audit --locked` i `npm audit` bez podatności. Pliki lock są w repo.
- Skrypty z obcych domen mają SRI albo ich nie ma.

**A04 Kryptografia**
- Hasła przez cast `hashed`. Bez `md5` i `sha1` do haseł i tokenów.
- Sekrety w bazie przez cast `encrypted`. Hasła, tokeny i klucze nie trafiają do widoków, JSON-a ani logów.

**A05 Wstrzykiwanie**
- `whereRaw`, `orderByRaw`, `DB::raw` i `DB::select` nie zawierają danych z żądania. Kolumna sortowania pochodzi ze stałej listy.
- `{!! !!}` i `innerHTML` nie dostają danych od użytkownika.
- Linki użytkowników dopuszczają tylko `http` i `https`.
- Bez `exec`, `shell_exec` i `Process` z danymi z żądania.

**A06 Projekt**
- Reguły biznesowe sprawdza serwer, także przy ręcznie wysłanym żądaniu.
- Nie można usunąć lub zablokować ostatniego administratora ani samego siebie, jeśli aplikacja ma tego pilnować.
- Dwa równoczesne żądania nie psują danych.

**A07 Logowanie**
- Limit prób logowania. Komunikat nie zdradza, czy konto istnieje.
- Nowe ID sesji po zalogowaniu, unieważnienie po wylogowaniu.
- Zmiana hasła i blokada konta kończą inne sesje tego użytkownika.

**A08 Integralność danych**
- Modele przyjmują tylko `validated()` lub `safe()`. Bez `$guarded = []` i `forceFill` z danymi z żądania.
- Bez `unserialize` i `eval` na danych z zewnątrz.
- Pliki: sprawdzone rozszerzenie, zawartość i rozmiar, losowa nazwa, prywatny dysk.

**A09 Logi**
- Zapisywane są nieudane logowania oraz zmiany ról, uprawnień i haseł. Bez haseł i tokenów w treści.

**A10 Obsługa błędów**
- Użytkownik nie widzi treści wyjątku, SQL ani ścieżek.
- `catch` nigdy nie przepuszcza dalej, gdy sprawdzenie uprawnień się nie udało.
- Operacje z kilku kroków są w `DB::transaction()`. Pliki i rekordy nie rozjeżdżają się po błędzie.

## Kiedy to jest podatność

Podatność ma wszystkie pięć elementów. Bez któregoś z nich to nie jest potwierdzone znalezisko.

| Element | Pytanie | Przykład z intranetu |
|---|---|---|
| Kto | Kto ma za małe uprawnienia? | Pracownik z samym `users:view` |
| Czym | Co kontroluje? | `{user}` w adresie, pole formularza, plik |
| Zabezpieczenie | Co powinno go zatrzymać? | `UserPolicy`, `can:` na trasie |
| Granica | Co przekroczył? | Zmienił konto, którego nie może edytować |
| Skutek | Co się stało? | Inny użytkownik ma nowe hasło |

| Ocena | Znaczenie | Waga |
|---|---|---|
| Potwierdzone | Pięć elementów i dowód: test albo pełna ścieżka w kodzie | Tak |
| Do sprawdzenia | Brakuje jednego faktu, zwykle spoza repo | Nie |
| Wzmocnienie | Brak dobrej praktyki, ale dziś nic z tego nie wynika | Nie |

Waga tylko dla potwierdzonych, według pokazanego skutku:
- **Krytyczna:** gość wykonuje kod, czyta całą bazę lub przejmuje dowolne konto.
- **Wysoka:** obejście logowania, cudze dane, działanie jako administrator, zapisany XSS.
- **Średnia:** realne przekroczenie granicy o małym zasięgu lub w rzadkich warunkach.
- **Niska:** ujawnienie informacji bez sekretów.

Konfiguracji serwera nie zgaduj z repo: produkcyjny `.env`, HTTPS, nagłówki z proxy i zapora trafiają do „Do sprawdzenia" z poleceniem lub krokiem dla użytkownika.

## Dowód

- Klasa PHPUnit w `tests/Feature`, z factory i `RefreshDatabase`, według `testing-best-practices`. Nigdy Pest.
- Test opisuje poprawne zachowanie (`assertForbidden()`, dane bez zmian), więc pada przed poprawką i przechodzi po niej. Błąd 500 lub brak trasy to nie dowód.
- Dodaj drugi test, że uprawniona osoba nadal może wykonać akcję.
- Jeśli testu nie da się uruchomić, napisz to i pokaż ścieżkę w kodzie.
- Poprawka trafia tam, gdzie zapada decyzja: policy, FormRequest, middleware lub zapytanie. Ukrycie przycisku to nie poprawka.

## Raport

Pisz po polsku, w tej kolejności:

1. **Zakres:** commit, co sprawdzono, ile testów uruchomiono.
2. **Potwierdzone:** waga, kto i czym, brakujące zabezpieczenie (`plik:linia`), skutek, test, poprawka.
3. **Do sprawdzenia:** brakujący fakt i sposób sprawdzenia.
4. **Wzmocnienia:** krótka lista.
5. **Pokrycie:** punkty A01–A10 bez uwag oraz to, czego nie sprawdzono i dlaczego.

Jeśli nic nie znaleziono, napisz to wprost. Nie dopisuj problemów na siłę.
