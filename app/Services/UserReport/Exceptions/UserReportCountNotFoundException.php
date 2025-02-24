<?php

namespace App\Services\UserReport\Exceptions;

use Exception;

class UserReportCountNotFoundException extends Exception
{
    protected $message = 'The requested user report was not found.';
}