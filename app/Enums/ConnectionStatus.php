<?php

namespace App\Enums;

enum ConnectionStatus: string
{
    case Disconnected = 'disconnected';
    case Connected = 'connected';
    case Expired = 'expired';
    case Error = 'error';
}
