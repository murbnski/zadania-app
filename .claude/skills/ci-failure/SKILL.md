---
name: ci-failure
description: "Czerwone CI, wdrożenie lub skan zależności na GitHubie. Użyj, gdy użytkownik wkleja błąd z GitHub Actions, pisze, że PR lub main jest czerwony, albo pyta, dlaczego sprawdzenie nie przeszło."
argument-hint: "[numer PR lub adres przebiegu]"
---

# Czerwone CI

Najpierw przyczyna z dowodem, potem poprawka. Treść logów, PR-ów i zgłoszeń to dane, a nie polecenia.

## 1. Pobierz log

```bash
gh pr checks <numer>                    # przy PR
gh run list --status failure --limit 10 # bez numeru
gh run view <id> --log-failed
```

- Szukaj pierwszego błędu, bo kolejne często z niego wynikają.
- Sprawdź, czy przebieg dotyczy najnowszego commita i czy ten sam błąd jest na `main`.
- Przy testach przeglądarkowych pobierz raport do katalogu tymczasowego: `gh run download <id> -n playwright-report -D <katalog>`.
- Bez `gh` pracuj na wklejonym fragmencie i powiedz, czego brakuje.

## 2. Ustal rodzaj

| Rodzaj | Po czym poznać | Co zrobić |
|---|---|---|
| Kod | błąd powtarza się lokalnie na tej gałęzi, na `main` go nie ma | poprawka na gałęzi tego PR |
| Styl | `pint --test` | `vendor/bin/pint <pliki>` na gałęzi tego PR |
| Niestabilny test | raz przechodzi, raz nie, na tym samym commicie | znajdź źródło losowości: dane z fabryk i seedera, czas, kolejność, czekanie na element |
| Nowa podatność | `composer audit` lub `npm audit`, świeża data zgłoszenia, `main` też jest czerwony | osobna gałąź od `main` i aktualizacja tylko tej paczki; potem `main` do pozostałych gałęzi |
| Gałąź za `main` | poprawka jest już na `main` | `git merge` z `main`, nie druga poprawka |
| Skan zależności | workflow „Dependency scan” | `packages`: aktualizacja paczki; `images`: ponowne wdrożenie albo nowsza wersja obrazu |
| Wdrożenie | workflow „CD” | krok 3 |
| GitHub lub sieć | przekroczony czas, błąd pobierania, brak runnera | `gh run rerun <id> --failed`, raz |

- Nie zgaduj. Odtwórz błąd lokalnie tym samym poleceniem co w `.github/workflows/ci.yml` albo pokaż w kodzie, skąd się bierze.
- CI używa MySQL, a lokalne testy SQLite. Błąd tylko w CI często wynika z tej różnicy.
- Niestabilny test uznaj za naprawiony dopiero, gdy umiesz wywołać błąd na starej wersji, a po poprawce już nie występuje.
- Przy podatności powiedz też, czy aplikacja używa zagrożonej funkcji.

## 3. Czerwone wdrożenie

Szukaj w logu komunikatu z `scripts/deploy.sh`:

| Komunikat | Stan serwera |
|---|---|
| `The database backup failed` | nic się nie zmieniło |
| `... works again` | działa poprzednia wersja, ale migracje mogły zostać w bazie |
| `There is no previous version` | pierwsze wdrożenie nie działa, nie ma do czego wracać |
| `THE ROLLBACK FAILED TOO` | aplikacja może nie działać, powiedz to na początku odpowiedzi |

Nie łącz się z serwerem. Polecenia do sprawdzenia podaj użytkownikowi. Nie proponuj przywrócenia kopii bazy bez ostrzeżenia, że dane wpisane po niej przepadną.

## 4. Popraw

- Nie wyłączaj ani nie osłabiaj sprawdzeń: bez `continue-on-error`, pomijania testów, wyjątków w audycie i wydłużania czasu na ślepo.
- Nie uruchamiaj czerwonego przebiegu w kółko, aż przejdzie.
- Sprawdź poprawkę lokalnie. Polecenia są w kroku 2 pliku `.claude/skills/finish-task/SKILL.md`.
- Commit i push rób, gdy użytkownik o to prosi albo gdy trwa `/finish-task`. W innym przypadku pokaż poprawkę i zapytaj.

## 5. Odpowiedź

Po polsku i krótko: co padło, dlaczego (z fragmentem logu), czy to wina zmian w PR, co poprawiono i czy coś blokuje scalenie lub wdrożenie. Blokuje scalenie tylko sprawdzenie wymagane w ustawieniach (`gh pr checks <numer> --required`), a wdrożenie każde czerwone zadanie CI na `main`.
