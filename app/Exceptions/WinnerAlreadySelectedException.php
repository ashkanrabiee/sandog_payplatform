<?php

namespace App\Exceptions;

class WinnerAlreadySelectedException extends RoscaException
{
    public function __construct()
    {
        parent::__construct('برنده این دوره قبلاً انتخاب شده است.', 'WINNER_ALREADY_SELECTED', 409);
    }
}
