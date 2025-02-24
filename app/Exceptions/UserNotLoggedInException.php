<?php

namespace App\Exceptions;

use Exception;

class UserNotLoggedInException extends Exception
{
    public function render($request)
    {
        // Redirect to the login page with an optional error message
        return redirect()->route('login')->withErrors(['msg' => 'شما باید لاگین باشید ']);
    }
}
