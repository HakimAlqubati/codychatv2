<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class JobStatus
{
    


    const JS_PENDING = 0;
    


    const JS_RUNNING = 1;
    


    const JS_SUCCESS = 2;
    


    const JS_FAILED = 3;

    private static $valueToName = [
        self::JS_PENDING => 'JS_PENDING',
        self::JS_RUNNING => 'JS_RUNNING',
        self::JS_SUCCESS => 'JS_SUCCESS',
        self::JS_FAILED => 'JS_FAILED',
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

