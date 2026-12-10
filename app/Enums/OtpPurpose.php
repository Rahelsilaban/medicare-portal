<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case VerifyEmail = 'verify_email';
    case ResetPassword = 'reset_password';
}
