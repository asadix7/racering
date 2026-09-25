<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Password Reset Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are the default lines which match reasons
    | that are given by the password broker for a password update attempt
    | has failed, such as for an invalid token or invalid new password.
    |
    */

    'reset'     => 'رمزعبور شما تغییر یافت !',
    'sent'      => 'لینک تغییر رمزعبور برای شما ارسال شد',
    'throttled' => 'لطفا صبر کنید قبل از تلاش مجدد',
    'token'     => 'توکن تغییر رمزعبور نامعتبر است',
    'user'      => "کاربری با این مشخصات یافت نشد",

    // Reset Password Email
    'resetEmailSubject' => "تغییر رمز عبور",
    'resetEmailText'    => "این ایمیل برای درخواست تغییر رمزعبور شما ارسال شده",
    'resetEmailButton'  => "تغییر رمز عبور",

    // Verify Code Email
    'otpEmailSubject' => "کد تایید",
    'otpEmailText'     => "کد تایید شما برای ورود به آتوریت:",
    'otpEmailFooter'   => "این کد تا چند دقیقه دیگر منقضی می‌شود. درصورتی که شما این درخواست را نداده اید لازم به کاری نیست.",

    //reset Password SMS
    'resetSMSText' => "سلام {name} !\nاز لینک زیر رمزعبورت رو تغییر بده\n{link}\n{app.name}",
];
