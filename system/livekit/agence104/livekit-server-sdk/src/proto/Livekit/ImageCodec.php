<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class ImageCodec
{
    


    const IC_DEFAULT = 0;
    


    const IC_JPEG = 1;

    private static $valueToName = [
        self::IC_DEFAULT => 'IC_DEFAULT',
        self::IC_JPEG => 'IC_JPEG',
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

