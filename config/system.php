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

];