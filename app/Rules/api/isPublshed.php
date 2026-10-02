<?php

namespace App\Rules\api;

use App\Models\BlogPost;
use Illuminate\Contracts\Validation\Rule;

class isPublshed implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public $model;
    public $publishKey;
    public $publishStatus;
    public $valueAttr;
    public function __construct($model = BlogPost::class, $valueAttr = 'id', $publishKey = 'publish', $publishStatus = 1)
    {
        $this->model         = $model;
        $this->publishStatus = $publishStatus;
        $this->publishKey    = $publishKey;
        $this->valueAttr     = $valueAttr;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $model = new $this->model();
        $post  = $model->firstWhere($this->valueAttr, $value);
        if (is_null($post)) {
            return false;
        }
        return ($post[$this->publishKey] === $this->publishStatus);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return ':attribute مورد نظر وجود ندارد';
    }
}
