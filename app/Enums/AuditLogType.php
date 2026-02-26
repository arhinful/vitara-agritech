<?php

namespace App\Enums;

enum AuditLogType: string
{
    case REQUEST = 'request';
    case ACTION = 'action';
}

