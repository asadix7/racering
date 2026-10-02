<?php

namespace App\Rules\api;

use Illuminate\Contracts\Validation\Rule;

class CategoryValidation implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public $type;

    public function __construct($type = null)
    {
        $this->type = $type;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value): bool
    {
        $category = \App\Models\Category::find($value);
        if (!is_null($category) && $category->type === $this->type) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message(): string
    {
        return __('validation.custom.category_validation');
    }
}
