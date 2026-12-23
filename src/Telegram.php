<?php

namespace mttzzz\LaravelTelegramLog;

use Exception;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Telegram
{
    /**
     * @param  mixed  $message
     */
    public static function log($message): void
    {
        $parsedMessage = match (gettype($message)) {
            'array' => $message,
            'object' => self::handleObject($message),
            default => ['message' => print_r($message, true)],
        };
        try {
            self::send($parsedMessage);
        } catch (\Throwable) {
            /* Telegram — side-channel уведомлений. Его сбой (429 / network /
               connection reset) НЕ должен порождать Sentry-событие или
               пробрасываться наружу — иначе error-storm множит шум
               (consumer уже залогировал исходную ошибку в Sentry). Глотаем. */
        }
    }

    /**
     * @return array<mixed>|string
     */
    public static function handleObject(object $message): array|string
    {
        return match (get_class($message)) {
            RequestException::class => self::handleRequestException($message),
            Collection::class => $message->toArray(),
            Exception::class => ['message' => $message->getMessage()],
            default => ['message' => print_r($message, true)]
        };
    }

    /**
     * @return array<mixed>
     */
    public static function handleRequestException(RequestException $exception): array
    {
        $data = $exception->response->json();
        /* Тело ответа бывает и скаляром JSON ("Unauthorized", 5, true): это не массив, шлём его как текст. */
        if (! is_array($data) || $data === []) {
            xml_parse_into_struct(xml_parser_create(), $exception->response->body(), $data);
        }

        return is_array($data) && $data !== [] ? $data : ['message' => (string) $exception->response->body()];
    }

    /**
     * @param  array<mixed>|string  $message
     */
    private static function send(array|string $message): void
    {
        $token = self::setting('token');
        $chatId = self::setting('chat_id');
        if ($token === '' || $chatId === '') {
            return;
        }

        $appName = self::setting('app_name');
        $text = '*'.$appName.'* '.PHP_EOL
            .'*'.self::setting('app_env').'* '.PHP_EOL
            .'* Message: * '.PHP_EOL
            .'```json'.json_encode($message, 64 | 128 | 256).'```';

        $query = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'Markdown',
        ];
        if (config('sentry.dsn')) {
            $keyboard = ['inline_keyboard' => [[[
                'text' => 'Перейти в sentry',
                'url' => config('app.sentryUrl'),
            ]]]];
            $query['reply_markup'] = json_encode($keyboard);
        }

        $api = 'https://api.telegram.org/bot'.$token;

        /* Без ->throw(): 429 / ошибочный статус не должны бросать исключение —
           уведомление просто не доставлено (fire-and-forget). Connection-ошибки
           (cURL) всё равно бросаются HTTP-клиентом и ловятся в log(). */
        if (mb_strlen($text) < 4096) {
            Http::get($api.'/sendMessage', $query);
        } else {
            Http::asMultipart()->attach('document', $text, $appName.'.txt')
                ->post($api.'/sendDocument', $query);
        }
    }

    /**
     * Настройка пакета строкой; не задана — пустая строка.
     */
    private static function setting(string $key): string
    {
        $value = config('telegramLog.'.$key);

        return is_scalar($value) ? (string) $value : '';
    }
}
