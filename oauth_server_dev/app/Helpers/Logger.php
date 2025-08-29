<?php

namespace App\Helpers;


use Illuminate\Support\Facades\Log;

class Logger
{
    /**
     * Записывает в лог-файл массивы или другие данные.
     *
     * @param mixed $data Данные для записи.
     * @param string $level Уровень логирования (info, error, debug и т.д.).
     */
    public static function log(mixed $data, string $level = 'info'): void
    {
        $message = is_array($data) || is_object($data)
            ? json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : (string) $data;

        Log::log($level, $message);
    }
}