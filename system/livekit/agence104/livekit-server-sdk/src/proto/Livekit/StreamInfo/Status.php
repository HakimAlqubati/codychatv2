<?php
 
 

namespace Livekit\StreamInfo;

use UnexpectedValueException;




class Status
{
    


    const ACTIVE = 0;
    


    const FINISHED = 1;
    


    const FAILED = 2;

    private static $valueToName = [
        self::ACTIVE => 'ACTIVE',
        self::FINISHED => 'FINISHED',
        self::FAILED => 'FAILED',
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

 
class_alias(Status::class, \Livekit\StreamInfo_Status::class);

