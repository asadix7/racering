<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class MaxTotalAwards implements Rule
{
    protected $maxTotal;

    public function __construct($maxTotal)
    {
        $this->maxTotal = $maxTotal;
    }

    public function passes($attribute, $value)
    {
        if (!is_array($value)) {
            return false;
        }

        $total = array_sum($value);

        return $total <= $this->maxTotal;
    }

    public function message()
    {
        $formatPrice = number_format($this->maxTotal);
        return "سقف مجاز برای کل جوایز  {$formatPrice}  میباشد ";
    }
}
