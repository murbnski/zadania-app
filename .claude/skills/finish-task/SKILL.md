---
name: finish-task
description: "Zamknięcie zadania: testy, Pint, recenzja, commit, wypchnięcie gałęzi i PR do main. Uruchamia je tylko użytkownik komendą /finish-task."
argument-hint: "[krótki opis zadania]"
disable-model-invocation: true
---

# Zamknięcie zadania

Wpisanie `/finish-task` to zgoda na commit, wypchnięcie bieżącej gałęzi i otwarcie PR do `main`. Nie obejmuje scalania PR, `push --force`, zmiany ustawień repozytorium ani innych gałęzi.

Opis od użytkownika: $ARGUMENTS

## 1. Co się zmieniło

- `git status`, `git diff` i `git log origin/main..HEAD`. Brak zmian: napisz to i zakończ.
- Na `main` najpierw utwórz gałąź `feature/...`, `fix/...` lub `chore/...`. Gdy PR tej gałęzi jest już scalony, też utwórz nową, od aktualnego `main`.
- Zmiany, których nie dotyczy zadanie, zostaw poza commitem i wymień w podsumowaniu. Jeśli nie da się ich rozdzielić, zapytaj.
- Hasło, klucz lub token w zmianach: zatrzymaj się i podaj plik i linię, bez wartości.

## 2. Sprawdzenie

Uruchom równolegle to, czego dotyczy zmiana:

| Zmiana | Sprawdzenie |
|---|---|
| PHP, Blade, trasy, konfiguracja, `composer.*` | `docker compose exec -T web php artisan test` i `docker compose exec -T web vendor/bin/pint --test` |
| Blade, CSS, JS, `package*.json` | testy przeglądarkowe, same budują frontend: `docker compose -f docker-compose.e2e.yml up --build --exit-code-from playwright`, potem `docker compose -f docker-compose.e2e.yml down` |
| `composer.lock` | `docker compose exec -T web composer audit --locked` |
| `package-lock.json` | `npm audit --audit-level=high` |
| Migracja | skill `laravel-migration-safety` |
| Tylko `.md` | nic |

- Przed testami PHPUnit sprawdź, że nie ma pliku `bootstrap/cache/config.php`. Z nim testy mogą trafić na bazę roboczą i ją wyczyścić. Jeśli jest, najpierw `docker compose exec -T web php artisan config:clear`.
- Brak dostępu do Dockera: `sg docker -c '<polecenie>'`. Jeśli i to nie działa, podaj polecenia użytkownikowi.
- Pint: popraw przez `vendor/bin/pint <pliki z tej zmiany>`, nie w całym projekcie.
- Czerwony test: popraw kod. Test zmień tylko wtedy, gdy zmieniło się oczekiwane zachowanie. Nie usuwaj go i nie pomijaj. Jeśli przyczyna leży poza zadaniem, zatrzymaj się i zapytaj.

## 3. Recenzja

Przy zmianach w kodzie, Dockerze lub workflowach uruchom agenta `laravel-reviewer`. Same teksty `.md` tego nie wymagają.

- Każdą uwagę sprawdź w kodzie. Potwierdzone popraw i powtórz krok 2. Odrzucone wymień z powodem.
- Uwagę, która zmienia zakres zadania, zostaw użytkownikowi.

## 4. Commit i PR

1. Dodaj pliki po nazwie, nie przez `git add -A`. Tytuł commita po angielsku: `feat:`, `fix:`, `chore:`, `ci:`, `test:`, `docs:`.
2. Pobierz `main`. Jeśli gałąź jest za nim, dołącz go przez `git merge` i powtórz krok 2. Konflikt, którego rozwiązanie nie jest oczywiste, pokaż użytkownikowi.
3. Wypchnij gałąź. `origin` używa SSH, a sesja nie ma klucza, więc:
   `git push https://github.com/murbnski/zadania-app.git HEAD:refs/heads/<gałąź>`
4. Otwórz PR przez `gh pr create --base main --head <gałąź>`. Jeśli już istnieje, wystarczy push. Repozytorium jest publiczne: w opisie nie podawaj danych osobowych, adresów serwerów ani sposobu wykorzystania luki, która działa jeszcze na produkcji.
5. Poczekaj na CI: `gh pr checks <numer> --watch`, w tle. Czerwone: skill `ci-failure`.

Opis PR po angielsku: co i dlaczego w kilku zdaniach, wykonane sprawdzenia, to, czego nie sprawdzono, oraz kroki po wdrożeniu, jeśli są potrzebne.

## 5. Podsumowanie

Po polsku i krótko: link do PR, wynik CI, lista plików, wyniki sprawdzeń, odrzucone uwagi z recenzji i to, czego nie sprawdzono. Scala użytkownik.
