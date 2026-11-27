<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Business Timezone
    |--------------------------------------------------------------------------
    |
    | Timestamps are stored in the application timezone (UTC). Shift windows
    | and business dates (handover date, report day boundaries) are evaluated
    | in this timezone. Shift start/end times in the `shifts` table are
    | interpreted as wall-clock times in this timezone.
    |
    */

    'business_timezone' => env('BUSINESS_TIMEZONE', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Shift Handover
    |--------------------------------------------------------------------------
    |
    | The HandOver Shift form is driven by the actual team/officer on duty and
    | does not require a planned roster row. A roster remains optional context
    | for reporting.
    |
    */

    'handover' => [
        // Allow an operator to take over for a team other than their home team.
        // When false, placement must be corrected in the officer master first.
        'allow_team_mismatch' => env('HANDOVER_ALLOW_TEAM_MISMATCH', true),
    ],

];
