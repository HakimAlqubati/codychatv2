<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class SIPTransport
{
    


    const SIP_TRANSPORT_AUTO = 0;
    


    const SIP_TRANSPORT_UDP = 1;
    


    const SIP_TRANSPORT_TCP = 2;
    


    const SIP_TRANSPORT_TLS = 3;

    private static $valueToName = [
        self::SIP_TRANSPORT_AUTO => 'SIP_TRANSPORT_AUTO',
        self::SIP_TRANSPORT_UDP => 'SIP_TRANSPORT_UDP',
        self::SIP_TRANSPORT_TCP => 'SIP_TRANSPORT_TCP',
        self::SIP_TRANSPORT_TLS => 'SIP_TRANSPORT_TLS',
    ];

    public static function name($value)
    {
        if (!isset(self::$valueToName[$value])) {
            throw new UnexpectedValueException(sprintf(
                    'Enum %s has no name defined for value %s', __CLASS__, $value));
        }
        return self::$valueToName[$value];
    }


    public static function value($name)
    {
        $const = __CLASS__ . '::' . strtoupper($name);
        if (!defined($const)) {
            throw new UnexpectedValueException(sprintf(
                    'Enum %s has no value defined for name %s', __CLASS__, $name));
        }
        return constant($const);
    }
}

