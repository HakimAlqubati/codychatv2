<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class ImageFileSuffix
{
    


    const IMAGE_SUFFIX_INDEX = 0;
    


    const IMAGE_SUFFIX_TIMESTAMP = 1;

    private static $valueToName = [
        self::IMAGE_SUFFIX_INDEX => 'IMAGE_SUFFIX_INDEX',
        self::IMAGE_SUFFIX_TIMESTAMP => 'IMAGE_SUFFIX_TIMESTAMP',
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

