<?php

namespace App\Modules\Identity\Enums;

enum SecurityEventType: string
{
    case Login = 'login';
    case LoginFailed = 'login_failed';
    case Lockout = 'lockout';
    case Logout = 'logout';
    case Registered = 'registered';
    case PasswordChanged = 'password_changed';
    case PasswordReset = 'password_reset';
}
