<?php

namespace App\Exceptions;

use Carbon\Exceptions\InvalidFormatException;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OTPErrors extends Exception
{
    protected $call_back_route_name;


    public function __construct(
        #[LanguageLevelTypeAware(['8.0' => 'string'], default: '')]
        $message = "",
        #[LanguageLevelTypeAware(['8.0' => 'string'], default: 'ee')]
        $call_back_route_name = "",
        #[LanguageLevelTypeAware(['8.0' => 'int'], default: '')]
        $code = 0,
        #[LanguageLevelTypeAware(['8.0' => 'Throwable|null'], default: 'Throwable')]
        $previous = null
    ) {
        $this->call_back_route_name = $call_back_route_name;
        parent::__construct($message, $code, $previous);
    }



    public function render($request)
    {
        return $this->handel_redirect();



        if ($this->getPrevious() instanceof ModelNotFoundException) {
            abort(404);
        } elseif ($this->getPrevious() instanceof InvalidFormatException) {
            abort(401, "Invalid Format");
        }
    }

    private function handel_redirect()
    {
        if (empty($this->call_back_route_name)) {
            return redirect()->back()->with(['error' => $this->getMessage()]);
        }

        return redirect()->route($this->call_back_route_name)->with(['error' => $this->getMessage()]);
    }

    /**
     * @param  mixed  $call_back_route_name
     * @return OTPErrors
     */
    public function setCallBackRouteName($call_back_route_name)
    {
        $this->call_back_route_name = $call_back_route_name;
        return $this;
    }
}
