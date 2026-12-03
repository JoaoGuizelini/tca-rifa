<?php

namespace App\Audit;

use OwenIt\Auditing\Contracts\Resolver;

class UrlResolver implements Resolver
{
    public static function resolve(\OwenIt\Auditing\Contracts\Auditable $auditable): string
    {
        // Do not persist arbitrary query parameters or tokens in the audit trail.
        return app()->runningInConsole() && !request()->route() ? 'console' : request()->url();
    }
}
