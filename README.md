# INN Checker

Тестовое: REST API для проверки организаций по ИНН через DaData с кэшем,
асинхронным обновлением через RabbitMQ и реалтайм-апдейтами по Mercure.

## Стек

PHP 8.2 / Symfony 7.1 / MySQL 8 / Doctrine / RabbitMQ / Memcached /
Mercure / Web Push (VAPID) / Nelmio API Doc / Docker.

## Запуск

```bash
cp .env .env.local
# прописать DADATA_TOKEN в .env.local
docker compose up -d --build
docker compose exec php php bin/console doctrine:migrations:migrate -n
docker compose exec php php bin/console doctrine:fixtures:load -n   # опционально
```

После старта:

- http://localhost:8080 — фронт
- http://localhost:8080/api/doc — Swagger UI
- http://localhost:8080/api/health — health-check
- http://localhost:15672 — RabbitMQ UI (guest/guest)

VAPID-ключи для push: `make vapid` → скопировать в `.env.local`.

## API

| Метод | Путь | Описание |
|---|---|---|
| GET | `/api/inn/{inn}` | Sync lookup. Cache → DB → DaData |
| POST | `/api/inn/{inn}/refresh` | Async через AMQP, апдейт прилетит по Mercure |
| GET | `/api/push/key` | Публичный VAPID-ключ |
| POST | `/api/push/subscribe`, `/unsubscribe` | Подписки браузера |
| GET | `/api/health` | Состояние БД / кэша / Mercure |

Ошибки в едином формате `{"error":{"message":"...","status":N}}`:
400 (валидация), 404 (нет в DaData), 429 (rate limit), 502 (DaData упал).

## Поведение

- **Кэш**: пул `app.dadata_cache`. В prod — Memcached, в dev — filesystem,
  в test — array. TTL `DADATA_CACHE_TTL` (1 час). При async refresh
  ключ инвалидируется.
- **Очередь**: транспорт `async` (AMQP) с retry 3× exp backoff и
  failure-транспортом. Воркер крутится отдельным контейнером.
- **Real-time**: после async refresh воркер публикует update в топик
  `inn/{inn}`, фронт подписан через EventSource.
- **Push**: после успешного refresh шлётся `SendPushMessage` всем
  подписчикам (если VAPID настроен).
- **Rate limit**: 30 req/min на IP (sliding window).

## Схема БД

`organizations` (id, inn UNQ, name, active, okved, raw_data JSON,
looked_up_at INDEX, created_at, updated_at) — апсерт по ИНН.

`push_subscriptions` (endpoint_hash UNQ, endpoint, p256dh, auth) —
VAPID-подписки.

## CLI

```bash
php bin/console app:inn:refresh-stale --older-than='1 day' --limit=100
```

## Качество

```bash
make stan   # phpstan level 6 + symfony/doctrine extensions
make cs     # php-cs-fixer (Symfony + risky)
make test   # phpunit (unit + functional, 21 теста)
```

CI: `.github/workflows/ci.yml`.
