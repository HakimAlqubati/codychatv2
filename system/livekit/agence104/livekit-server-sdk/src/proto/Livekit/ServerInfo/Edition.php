<?php
 
 

namespace Livekit\ServerInfo;

use UnexpectedValueException;




class Edition
{
    


    const Standard = 0;
    


    const Cloud = 1;

    private static $valueToName = [
        self::Standard => 'Standard',
        self::Cloud => 'Cloud',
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

 
class_alias(Edition::class, \Livekit\ServerInfo_Edition::class);

