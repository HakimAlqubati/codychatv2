<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class ConnectionQuality
{
    


    const POOR = 0;
    


    const GOOD = 1;
    


    const EXCELLENT = 2;
    


    const LOST = 3;

    private static $valueToName = [
        self::POOR => 'POOR',
        self::GOOD => 'GOOD',
        self::EXCELLENT => 'EXCELLENT',
        self::LOST => 'LOST',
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

