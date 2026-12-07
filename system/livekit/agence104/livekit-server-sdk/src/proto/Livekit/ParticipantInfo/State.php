<?php
 
 

namespace Livekit\ParticipantInfo;

use UnexpectedValueException;




class State
{
    




    const JOINING = 0;
    




    const JOINED = 1;
    




    const ACTIVE = 2;
    




    const DISCONNECTED = 3;

    private static $valueToName = [
        self::JOINING => 'JOINING',
        self::JOINED => 'JOINED',
        self::ACTIVE => 'ACTIVE',
        self::DISCONNECTED => 'DISCONNECTED',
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

 
class_alias(State::class, \Livekit\ParticipantInfo_State::class);

