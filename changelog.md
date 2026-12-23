# Changelog

All notable changes to `LaravelTelegramLog` will be documented in this file.

## Unreleased

### Fixed
- `Telegram::log()` с `RequestException`, у которого тело ответа — скаляр JSON (`"Unauthorized"`, `5`, `true`),
  бросал `TypeError` наружу. Теперь такое тело уходит в уведомление текстом.
- Имя и окружение приложения в заголовке сообщения берутся из конфига пакета (`telegramLog.app_name`,
  `telegramLog.app_env`, те же `APP_NAME` и `APP_ENV`): при закэшированном конфиге `env()` вне `config/`
  возвращает `null`, и заголовок приходил пустым.

## Version 2.4.8

### Fixed
- Сбой доставки уведомления больше не амплифицирует ошибки: `Telegram::send()`
  убрал `->throw()`, а `Telegram::log()` не вызывает `Sentry\captureException`
  при сбое (429 / network / connection reset) — провал глотается молча.
  Уведомления — fire-and-forget side-channel; их сбой не должен порождать
  Sentry-события/исключения и плодить error-storm. Также убрана неявная
  зависимость от `sentry/sentry` (которой не было в `require`).

## Version 1.0

### Added
- Everything
