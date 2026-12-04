<?php
 
 

namespace Livekit\ParticipantInfo;

use UnexpectedValueException;




class Kind
{
    




    const STANDARD = 0;
    




    const INGRESS = 1;
    




    const EGRESS = 2;
    




    const SIP = 3;
    




    const AGENT = 4;

    private static $valueToName = [
        self::STANDARD => 'STANDARD',
        self::INGRESS => 'INGRESS',
        self::EGRESS => 'EGRESS',
        self::SIP => 'SIP',
        self::AGENT => 'AGENT',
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

 
class_alias(Kind::class, \Livekit\ParticipantInfo_Kind::class);

