<?php

require dirname(__DIR__).'/vendor/autoload.php';

$database = dirname(__DIR__).'/database/testing.sqlite';
if (! is_file($database) && ! touch($database)) {
    throw new RuntimeException('Unable to create the PHPUnit SQLite database.');
}

$_SERVER['DB_DATABASE'] = $_ENV['DB_DATABASE'] = $database;
putenv('DB_DATABASE='.$database);
