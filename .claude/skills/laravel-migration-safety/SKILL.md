---
name: laravel-migration-safety
description: "Bezpieczne migracje na produkcji w tym intranecie (MySQL 8.4, automatyczne wycofanie wdrożenia). Użyj przy każdej nowej migracji, zmianie lub usuwaniu kolumn, tabel, indeksów i kluczy obcych, uzupełnianiu danych w istniejących wierszach oraz przy przeglądzie PR z migracją."
---

# Bezpieczne migracje

Zasady ogólne (indeksy, klucze obce, uzupełnianie danych, `down()`) są w `laravel-best-practices/rules/migrations.md`. Tu jest tylko to, co wynika z MySQL i z naszego wdrożenia.

## Zgodność z poprzednią wersją kodu

`scripts/deploy.sh` po nieudanym wdrożeniu przywraca poprzedni kod, ale nie bazę. Stary kod musi więc działać na nowym schemacie.

| Zmiana | Jak |
|---|---|
| Nowa kolumna | `nullable()` albo `default()`, bo stary kod jej nie wypełni |
| Usunięcie kolumny lub tabeli | Najpierw wdrożenie kodu, który jej nie używa, potem osobne z migracją |
| Zmiana nazwy | Nowa kolumna, zapis do obu i skopiowanie danych, przełączenie odczytu, na końcu usunięcie starej |
| Kolumna wymagana lub unikalna | Najpierw `nullable()` i uzupełnienie danych, ograniczenie w kolejnym wdrożeniu |
| Nowa wartość enuma w bazie | Nic jej nie zapisuje w migracji do wierszy, które czyta stary kod |

## Jedna migracja, jedna zmiana

MySQL nie cofa zmian schematu po błędzie, także w transakcji. Migracja przerwana w połowie zostawia część zmian, a ponowne uruchomienie kończy się błędem „już istnieje”. Dlatego:

- jedna migracja zmienia jedną tabelę, a dane uzupełnia osobna migracja lub komenda,
- uzupełnianie danych można bezpiecznie uruchomić drugi raz i idzie porcjami (`chunkById`).

## Blokady w MySQL

| Operacja | Zapis do tabeli w trakcie |
|---|---|
| Dodanie lub usunięcie kolumny | zwykle natychmiast |
| Dodanie zwykłego indeksu | działa |
| Zmiana typu kolumny | zablokowany, tabela jest kopiowana (poza niektórymi wydłużeniami `VARCHAR`) |
| Dodanie klucza obcego do istniejącej tabeli | zablokowany, tabela jest kopiowana |

- Przy dużej tabeli dodaj do nowej kolumny `->instant()`. Migracja skończy się wtedy błędem, zamiast po cichu kopiować tabelę.
- Małe tabele, jak dziś w intranecie, nie wymagają osobnych zabiegów. Nie komplikuj migracji na zapas.
- Klucz obcy dostaje indeks od MySQL. Nie dodawaj drugiego.

## Sprawdzenie przed PR

CI uruchamia migracje na MySQL, ale tylko w górę i na pustej bazie. Migrację w dół sprawdź na osobnej bazie, nigdy na produkcji ani na bazie roboczej. Komendy uruchamia użytkownik:

```bash
docker compose exec db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root -e "CREATE DATABASE migration_check; GRANT ALL ON migration_check.* TO \"$MYSQL_USER\"@\"%\""'
docker compose exec web php artisan config:clear
docker compose exec -e DB_DATABASE=migration_check web php artisan db:show
```

`db:show` musi pokazać bazę `migration_check`. Jeśli pokazuje inną, przerwij. Potem:

```bash
docker compose exec -e DB_DATABASE=migration_check web php artisan migrate --seed
docker compose exec -e DB_DATABASE=migration_check web php artisan migrate:rollback --step=1
docker compose exec -e DB_DATABASE=migration_check web php artisan migrate
docker compose exec db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -u root -e "DROP DATABASE migration_check"'
```

`--step` to liczba nowych migracji. Jeśli `down()` kasuje dane, których nie da się odtworzyć, napisz to w komentarzu i w opisie PR.
