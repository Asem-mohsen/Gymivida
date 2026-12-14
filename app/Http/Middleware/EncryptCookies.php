<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Marketing\Attribution;
use App\Support\Marketing\Consent;
use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

/**
 * Cookies written by the browser (consent banner, Google Analytics, Meta) or read by other
 * tools can't be Laravel-encrypted: without this they would read as empty on the server.
 */
class EncryptCookies extends Middleware
{
    protected $except = [
        Consent::COOKIE,
        Attribution::COOKIE,
        '_ga',
        '_fbp',
        '_fbc',
    ];

    public function isDisabled($name)
    {
        // _ga_<measurement id> (one per GA4 property).
        return parent::isDisabled($name) || str_starts_with((string) $name, '_ga_');
    }
}
