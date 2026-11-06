<?php

namespace App\Rules\Media;

use Illuminate\Contracts\Validation\Rule;

class GalleryLimit implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public $maxFiles;
    public $object;
    public function __construct($mediaDriver, $object)
    {
        $this->maxFiles = (int)config("app.media.{$mediaDriver}.maxFiles");
        $this->object   = $object;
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
        $count = $this->object->meta()->whereIn('key', ['gallery', 'pending_gallery'])->count();
        if (is_array($value)) {
            $count += count($value);
        } else {
            $count += 1;
        }
        return $count <= (int)@$this->maxFiles;
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'شما حداکثر تعداد فایل برای آپلود را استفاده نموده اید';
    }
}
