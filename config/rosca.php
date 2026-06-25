<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Payment Due Window
    |--------------------------------------------------------------------------
    | Number of days after a cycle starts that member contributions are due.
    */
    'payment_due_days' => (int) env('ROSCA_PAYMENT_DUE_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Reminder Window
    |--------------------------------------------------------------------------
    | How many days before due_date a payment reminder is dispatched.
    */
    'reminder_days_before' => (int) env('ROSCA_REMINDER_DAYS_BEFORE', 3),
];
