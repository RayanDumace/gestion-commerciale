<?php

namespace App\Services\Sync;

class SyncContext
{
    public static bool $recording = true;

    public static function withoutRecording(callable $callback): mixed
    {
        static::$recording = false;

        try {
            return $callback();
        } finally {
            static::$recording = true;
        }
    }
}
