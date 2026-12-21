<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Legacy data import (Phase 6)
    |--------------------------------------------------------------------------
    |
    | The key the legacy application encrypted the secrets with: 64
    | hexadecimal characters (SECRETKEY in the legacy
    | application/helpers/crypt.php). Only needed while importing; remove
    | it from .env afterwards.
    |
    */

    'secret_key' => env('LEGACY_SECRET_KEY'),

];
