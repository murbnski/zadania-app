---
name: security-checklist
description: "Zasady bezpieczeństwa tego intranetu. Użyj przy dodawaniu lub zmianie tras, kontrolerów, FormRequestów, policy, uprawnień, kont użytkowników, uploadu i serwowania plików, linków od użytkowników, Dockera, CI/CD oraz przy przeglądzie zmian przed PR."
---

# Lista bezpieczeństwa

Przejdź punkty, których dotyczy zmiana. Problem zgłaszaj z plikiem i linią, po potwierdzeniu w kodzie.

## Dostęp

- Każda trasa poza logowaniem jest w grupie `['auth', 'active']` i ma `can:modul:akcja` albo policy. Wyjątki: `/`, `/password`, `/logout`.
- Ukrycie przycisku przez `@can` to tylko wygląd. Backend blokuje akcję niezależnie od niego.
- Zwykły użytkownik nie zmienia konta administratora, ról, cudzych haseł ani własnych uprawnień i nadaje tylko te uprawnienia, które sam ma. Reguły są w `app/Policies/UserPolicy.php` i `PermissionController`.
- Pola zależne od uprawnień dostają regułę w FormRequest tylko wtedy, gdy wolno je zmienić (wzór: `SaveUserRequest`).

## Dane wejściowe

- Do modelu trafia tylko `validated()` lub `safe()`, nigdy `$request->all()`.
- W Blade używaj `{{ }}`. Bez `{!! !!}` na danych od użytkownika. W JS używaj `textContent`, nie `innerHTML`.
- Linki od użytkowników: tylko `http` i `https`, sprawdzane przy zapisie i przy wyświetlaniu (wzór: `GuideItem::url`).
- Zapytania przez Eloquent lub z parametrami, bez sklejania SQL z danych.

## Pliki

- Zapis na prywatnym dysku `local`, pod losową nazwą (wzór: `app/Support/GuideStorage.php`). Nigdy w `public/`.
- Sprawdzaj rozszerzenie, zawartość i rozmiar (wzór: `SaveGuideItemRequest`). Bez SVG, HTML i plików wykonywalnych.
- Serwuj przez kontroler po sprawdzeniu uprawnienia. W przeglądarce otwieraj tylko PDF, wideo i miniaturki, resztę wysyłaj jako pobranie.
- Plik używany przez kilka rekordów usuwaj dopiero, gdy nie używa go żaden.

## Konfiguracja

- Żadnych haseł, kluczy ani tokenów w repo i logach. Nie czytaj `.env`, `.env.*` ani `~/.ssh`.
- Porty bazy i Redisa nie mogą być dostępne z zewnątrz: bez `ports` albo z `127.0.0.1:`.
- Produkcja: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS i `SESSION_SECURE_COOKIE=true`.
- Seedery z kontami testowymi nie działają na produkcji.
- Komunikaty błędów nie zdradzają szczegółów technicznych.

## Wdrożenie

- Przed migracją na produkcji zawsze powstaje kopia bazy. Bez udanej kopii wdrożenie się nie zaczyna (`scripts/deploy.sh`).
- Na serwer trafia tylko commit, który przeszedł CI po pushu do `main`, a nie najnowszy stan gałęzi.
- Migracja działa także z poprzednią wersją kodu, bo wycofanie przywraca kod, ale nie bazę. Usunięcie lub zmianę nazwy kolumny rób w osobnym, późniejszym wdrożeniu.
- Nowa akcja zewnętrzna w workflow jest przypięta do pełnego SHA, a `permissions` daje tylko to, co potrzebne.

## Testy

- Każda nowa blokada ma test `assertForbidden()` dla zapisu, a nie tylko dla wyświetlenia strony.
- Gość jest przekierowany na `/login`.
- `UploadedFile::fake()` podaje typ zadeklarowany, a nie wykryty. Zgodność zawartości testuj prawdziwym plikiem.
