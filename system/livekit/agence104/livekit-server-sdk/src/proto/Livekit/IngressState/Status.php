<?php
 
 

namespace Livekit\IngressState;

use UnexpectedValueException;




class Status
{
    


    const ENDPOINT_INACTIVE = 0;
    


    const ENDPOINT_BUFFERING = 1;
    


    const ENDPOINT_PUBLISHING = 2;
    


    const ENDPOINT_ERROR = 3;
    


    const ENDPOINT_COMPLETE = 4;

    private static $valueToName = [
        self::ENDPOINT_INACTIVE => 'ENDPOINT_INACTIVE',
        self::ENDPOINT_BUFFERING => 'ENDPOINT_BUFFERING',
        self::ENDPOINT_PUBLISHING => 'ENDPOINT_PUBLISHING',
        self::ENDPOINT_ERROR => 'ENDPOINT_ERROR',
        self::ENDPOINT_COMPLETE => 'ENDPOINT_COMPLETE',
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

 
class_alias(Status::class, \Livekit\IngressState_Status::class);

