<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Throwable;

/**
 * Returns an exception message that is safe to show to end users.
 * Business-rule exceptions (thrown deliberately with a user-facing message) pass through;
 * database, PHP runtime and other internal errors are logged and replaced by a generic message,
 * so SQL statements, table names and file paths never reach the browser.
 */
class SafeError
{
    public const GENERIC = 'একটি অভ্যন্তরীণ ত্রুটি হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন। (An internal error occurred. Please try again.)';

    public static function message(Throwable $e): string
    {
        if (self::isInternal($e)) {
            report($e);
            return self::GENERIC;
        }

        return $e->getMessage();
    }

    private static function isInternal(Throwable $e): bool
    {
        return $e instanceof QueryException
            || $e instanceof \PDOException
            || $e instanceof \Error            // TypeError, ArgumentCountError, etc.
            || $e instanceof \ErrorException;  // PHP warnings/notices converted to exceptions
    }
}
