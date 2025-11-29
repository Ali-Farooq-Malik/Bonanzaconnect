<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config as FacadesConfig;

class TDB
{
    public static function setConnection($dbName)
    {
        config(['database.connections.' . $dbName => [
            'database' => $dbName,
            'driver' => env('DB_CONNECTION'),
            'host' => env('DB_HOST'),
            'username' => env('DB_USERNAME'),
            'password' => env('DB_PASSWORD'),
        ]]);

        FacadesConfig::set('database.default', $dbName);

        return DB::connection($dbName);
    }

    public static function setDefaultConnection()
    {
        config(['database.connections.' . env('DB_DATABASE') => [
            'database' => env('DB_DATABASE'),
            'driver' => env('DB_CONNECTION'),
            'host' => env('DB_HOST'),
            'username' => env('DB_USERNAME'),
            'password' => env('DB_PASSWORD')
        ]]);

        FacadesConfig::set('database.default', env('DB_DATABASE'));
    }
}
