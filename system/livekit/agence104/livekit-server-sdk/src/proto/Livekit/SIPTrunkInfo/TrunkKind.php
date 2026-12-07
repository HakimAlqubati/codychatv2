<?php
 
 

namespace Livekit\SIPTrunkInfo;

use UnexpectedValueException;




class TrunkKind
{
    


    const TRUNK_LEGACY = 0;
    


    const TRUNK_INBOUND = 1;
    


    const TRUNK_OUTBOUND = 2;

    private static $valueToName = [
        self::TRUNK_LEGACY => 'TRUNK_LEGACY',
        self::TRUNK_INBOUND => 'TRUNK_INBOUND',
        self::TRUNK_OUTBOUND => 'TRUNK_OUTBOUND',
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

 
class_alias(TrunkKind::class, \Livekit\SIPTrunkInfo_TrunkKind::class);

