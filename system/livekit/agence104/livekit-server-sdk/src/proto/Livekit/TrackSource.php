<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class TrackSource
{
    


    const UNKNOWN = 0;
    


    const CAMERA = 1;
    


    const MICROPHONE = 2;
    


    const SCREEN_SHARE = 3;
    


    const SCREEN_SHARE_AUDIO = 4;

    private static $valueToName = [
        self::UNKNOWN => 'UNKNOWN',
        self::CAMERA => 'CAMERA',
        self::MICROPHONE => 'MICROPHONE',
        self::SCREEN_SHARE => 'SCREEN_SHARE',
        self::SCREEN_SHARE_AUDIO => 'SCREEN_SHARE_AUDIO',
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

