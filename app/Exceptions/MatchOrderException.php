<?php

namespace App\Exceptions;

use Exception;

/**
 * Thrown when an action is attempted before earlier weeks / matches are finished.
 * The extra "redirect" payload lets the dashboard guide the organizer to the blocking week.
 */
class MatchOrderException extends Exception
{
    public function __construct(string $message, private array $redirect = [])
    {
        parent::__construct($message);
    }

    public function redirect(): array
    {
        return $this->redirect;
    }
}
