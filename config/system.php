<?php

return [

    /*
    |--------------------------------------------------------------------------
    | BIR Registration Status
    |--------------------------------------------------------------------------
    | Set to true once the business has completed BIR registration and
    | submitted their Certificate of Registration (Form 2303).
    | This unlocks the System settings tab for the owner.
    |
    */

    'bir_registered' => env('BIR_REGISTERED', false),

    /*
    |--------------------------------------------------------------------------
    | Idle Sign Out
    |--------------------------------------------------------------------------
    | Minutes with no taps, clicks or typing before the system signs the
    | person out. A warning alert shows one minute before. Keep this
    | lower than SESSION_LIFETIME.
    |
    */

    'idle_minutes' => (int) env('IDLE_SIGN_OUT_MINUTES', 15),

];
