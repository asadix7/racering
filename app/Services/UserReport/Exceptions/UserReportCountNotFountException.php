<?php

namespace App\Services\UserReport\Exceptions;

use Exception;

class UserReportNotFoundException extends Exception
{
    protected $message = 'The requested user report was not found.';
}