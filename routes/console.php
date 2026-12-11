<?php

use App\Http\Middleware\VerifyErpAccessKey;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('erp:access-link {--rotate : Rotate ERP_ACCESS_KEY in .env} {--env-file= : Optional path to the .env file}', function () {
    if ($this->option('rotate')) {
        $key = Str::random(32);
        $envPath = (string) ($this->option('env-file') ?: app()->environmentFilePath());
        $contents = is_file($envPath) ? (string) file_get_contents($envPath) : '';

        if (preg_match('/^ERP_ACCESS_KEY=.*$/m', $contents)) {
            $contents = preg_replace('/^ERP_ACCESS_KEY=.*$/m', 'ERP_ACCESS_KEY='.$key, $contents);
        } else {
            $contents = rtrim($contents, "\r\n").($contents === '' ? '' : PHP_EOL).'ERP_ACCESS_KEY='.$key.PHP_EOL;
        }

        file_put_contents($envPath, $contents);
        config(['erp.access_key' => $key]);
        $this->comment('ERP_ACCESS_KEY rotated. Run "php artisan config:clear" if config is cached.');
    }

    $key = (string) config('erp.access_key', '');

    if (strlen($key) < VerifyErpAccessKey::MIN_KEY_LENGTH) {
        $this->error('ERP_ACCESS_KEY is missing or shorter than 16 characters. Run: php artisan erp:access-link --rotate');

        return 1;
    }

    $this->info(route('erp.login', ['accessKey' => $key]));

    return 0;
})->purpose('Print (or rotate) the secret staff ERP login URL');
