<?php

/**
 * Annual membership fees in RM (from the public membership page; confirm with MAP before relying on the numbers).
 * Life members pay once and never renew, so they are 0 here and are left out of arrears.
 * Member types not listed (blank or "test") are left out too.
 */
return [
    'annual_fees' => [
        'student' => 30,
        'ordinary' => 80,
        'associate' => 80,
        'life' => 0,
    ],
];
