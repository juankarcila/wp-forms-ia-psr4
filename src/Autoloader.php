<?php

namespace FormsIA;

defined('ABSPATH') || exit;

final class Autoloader {

    private const PREFIX = 'FormsIA\\';

    private static $registered = false;

    public static function register(): void {
        if (self::$registered) {
            return;
        }

        spl_autoload_register([self::class, 'autoload']);
        self::$registered = true;
    }

    public static function autoload(string $class): void {
        if (strpos($class, self::PREFIX) !== 0) {
            return;
        }

        $relative_class = substr($class, strlen(self::PREFIX));
        $file = __DIR__ . '/' . str_replace('\\', '/', $relative_class) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
}