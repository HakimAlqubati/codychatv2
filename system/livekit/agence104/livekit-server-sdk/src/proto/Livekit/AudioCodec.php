<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class AudioCodec
{
    


    const DEFAULT_AC = 0;
    


    const OPUS = 1;
    


    const AAC = 2;

    private static $valueToName = [
        self::DEFAULT_AC => 'DEFAULT_AC',
        self::OPUS => 'OPUS',
        self::AAC => 'AAC',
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

