<?php

namespace App\Competition\Commands\InviteUser;

use App\Rules\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PHPUnit\TextUI\XmlConfiguration\Exception;

class InviteRequestValidator
{
    protected Request $request;

    public function __construct(Request $request, $user)
    {
        $this->request = $request;
        $this->user    = $user; // inviter
    }

    public function validate()
    {
        $rules = [
            'type'        => ['required', 'string', Rule::in(['registered', 'unregistered'])],
            'invite_type' => ['required_if:type,registered', 'string', Rule::in(['User'])],
            'invite_to'   => ['required_if:type,registered', 'string'],
            'name'        => ['required_if:type,unregistered', 'string'],
        ];

        if ($this->request->get('type') === 'registered') {
            $rules['invite_to'][] = 'exists:users,username';
        }

        if ($this->request->get('type') === 'unregistered') {
            $rules['phone'] = ['required', 'string', 'max:16', 'min:11', new PhoneNumber()];
        }


        $validator = Validator::make($this->request->all(), $rules);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        $inviteeUsername = $this->request->get('invite_to');
        if ($inviteeUsername && $this->user->username === $inviteeUsername) {
            throw new Exception('شما نمی‌توانید خودتان را دعوت کنید');
        }


        return true;
    }
}
