<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class IngressInput
{
    


    const RTMP_INPUT = 0;
    


    const WHIP_INPUT = 1;
    




    const URL_INPUT = 2;

    private static $valueToName = [
        self::RTMP_INPUT => 'RTMP_INPUT',
        self::WHIP_INPUT => 'WHIP_INPUT',
        self::URL_INPUT => 'URL_INPUT',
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

