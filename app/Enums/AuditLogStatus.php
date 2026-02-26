<?php

namespace App\Enums;

enum AuditLogStatus: string
{
    case SUCCESS = 'success';
    case ERROR = 'error';
}

