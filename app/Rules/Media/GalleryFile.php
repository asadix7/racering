<?php

namespace App\Rules\Media;

use Illuminate\Contracts\Validation\Rule;

class GalleryFile implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public $object;
    public function __construct($object)
    {
        $this->object = $object;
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
        return !is_null($this->object->meta()->whereIn('key', ['gallery', 'pending_gallery'])->firstWhere(['value' => $value]));
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'تصویر مورد نظر یافت نشد';
    }
}
