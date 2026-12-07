<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class WorkerStatus
{
    


    const WS_AVAILABLE = 0;
    


    const WS_FULL = 1;

    private static $valueToName = [
        self::WS_AVAILABLE => 'WS_AVAILABLE',
        self::WS_FULL => 'WS_FULL',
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

