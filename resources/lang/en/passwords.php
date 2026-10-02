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

    'reset'     => 'Your password has been reset!',
    'sent'      => 'We send your password reset link!',
    'throttled' => 'Please wait before retrying.',
    'token'     => 'This password reset token is invalid.',
    'user'      => "User not found.",

    // Reset Password Email
    'resetEmailSubject' => "Reset Password Notification",
    'resetEmailText'    => "You are receiving this email because we received a password reset request for your account.",
    'resetEmailButton'  => "Reset Password",

    // Verify Code Email
    'otpEmailSubject' => "Verification Code",
    'otpEmailText'     => "Your verification code for Atorit:",
    'otpEmailFooter'   => "This code will expire in a few minutes. If you did not request this, no further action is required.",

    //reset Password SMS
    'resetSMSText' => "Hello {name} !\nChange your password from this link\n{link}\n{app.name}",
];
