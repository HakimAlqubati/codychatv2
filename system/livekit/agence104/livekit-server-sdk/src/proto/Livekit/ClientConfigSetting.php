<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class ClientConfigSetting
{
    


    const PBUNSET = 0;
    


    const DISABLED = 1;
    


    const ENABLED = 2;

    private static $valueToName = [
        self::PBUNSET => 'PBUNSET',
        self::DISABLED => 'DISABLED',
        self::ENABLED => 'ENABLED',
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

