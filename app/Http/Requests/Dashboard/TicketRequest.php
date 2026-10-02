<?php

namespace App\Http\Requests\Dashboard;

use App\Models\Ticket;
use App\Rules\api\CategoryValidation;
use App\Rules\HTMLContent;
use Illuminate\Foundation\Http\FormRequest;

class TicketRequest extends FormRequest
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
        return [
            'subject'        => ['required', 'string', 'max:255'],
            'department_id'  => ['required', 'exists:categories,id', new CategoryValidation(morphName(Ticket::class))],
            'competition_id' => ['nullable', 'integer', 'exists:competitions,id'],
            'message'        => ['required', 'string', new HTMLContent()],
            'attachments'    => ['nullable', 'array', 'max:10'],
            'attachments.*'  => ['file', 'mimes:png,jpg,pdf,doc,docx,zip,rar,7z,mp3', 'max:10240'],
        ];
    }
}
