<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class JobType
{
    


    const JT_ROOM = 0;
    


    const JT_PUBLISHER = 1;

    private static $valueToName = [
        self::JT_ROOM => 'JT_ROOM',
        self::JT_PUBLISHER => 'JT_PUBLISHER',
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

