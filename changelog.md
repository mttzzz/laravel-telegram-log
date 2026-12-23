# Changelog

All notable changes to `LaravelTelegramLog` will be documented in this file.

## Version 2.5.0

### Changed
- Запасных токена и чата в пакете больше нет: `TELEGRAM_LOG_BOT_TOKEN` и `TELEGRAM_LOG_CHAT_ID` задаёт приложение.
  Не задано хотя бы одно — `Telegram::log()` молча ничего не отправляет и запроса к Telegram не делает.

### Fixed
- `Telegram::log()` с `RequestException`, у которого тело ответа — скаляр JSON (`"Unauthorized"`, `5`, `true`),
  бросал `TypeError` наружу. Теперь такое тело уходит в уведомление текстом.
- Имя и окружение приложения в заголовке сообщения берутся из конфига пакета (`telegramLog.app_name`,
  `telegramLog.app_env`, те же `APP_NAME` и `APP_ENV`): при закэшированном конфиге `env()` не читает `.env`,
  и заголовок приходил пустым.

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
