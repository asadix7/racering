<?php

namespace App\Http\Requests\Dashboard;

use App\Enums\ComplaintStatus;
use App\Rules\HTMLContent;
use Illuminate\Foundation\Http\FormRequest;

class ComplaintReplyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $availableStatusForOwner = implode(",", array_keys(ComplaintStatus::availableStatusForOwner()));

        $availableStatusForOwner .= "," . ComplaintStatus::ADMIN_CHECK->value;

        if (isAdmin()) {
            $availableStatusForOwner = implode(",", array_keys(ComplaintStatus::availableStatusForAdmin()));
        }


        return [
            'message'       => ['required', 'string', new HTMLContent()],
            'status'        => ['nullable', 'int', "in:" . $availableStatusForOwner],
            'attachments'   => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:png,jpg,pdf,doc,docx,zip,rar,7z,mp3', 'max:10240'],
        ];
    }


    public function messages()
    {
        return [
            'message' => 'مقدار متن باید یک رشته مناسب باشد.',
        ];
    }
}
