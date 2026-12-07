<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class TrackType
{
    


    const AUDIO = 0;
    


    const VIDEO = 1;
    


    const DATA = 2;

    private static $valueToName = [
        self::AUDIO => 'AUDIO',
        self::VIDEO => 'VIDEO',
        self::DATA => 'DATA',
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

