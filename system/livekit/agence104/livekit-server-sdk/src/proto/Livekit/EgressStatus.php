<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class EgressStatus
{
    


    const EGRESS_STARTING = 0;
    


    const EGRESS_ACTIVE = 1;
    


    const EGRESS_ENDING = 2;
    


    const EGRESS_COMPLETE = 3;
    


    const EGRESS_FAILED = 4;
    


    const EGRESS_ABORTED = 5;
    


    const EGRESS_LIMIT_REACHED = 6;

    private static $valueToName = [
        self::EGRESS_STARTING => 'EGRESS_STARTING',
        self::EGRESS_ACTIVE => 'EGRESS_ACTIVE',
        self::EGRESS_ENDING => 'EGRESS_ENDING',
        self::EGRESS_COMPLETE => 'EGRESS_COMPLETE',
        self::EGRESS_FAILED => 'EGRESS_FAILED',
        self::EGRESS_ABORTED => 'EGRESS_ABORTED',
        self::EGRESS_LIMIT_REACHED => 'EGRESS_LIMIT_REACHED',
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

