<?php

namespace App\Services\UserReport\Exceptions;

use Exception;

class InvalidReportStatusException extends Exception
{
    protected $message = 'The provided status for the user report is invalid.';
}