<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class DisconnectReason
{
    


    const UNKNOWN_REASON = 0;
    




    const CLIENT_INITIATED = 1;
    




    const DUPLICATE_IDENTITY = 2;
    




    const SERVER_SHUTDOWN = 3;
    




    const PARTICIPANT_REMOVED = 4;
    




    const ROOM_DELETED = 5;
    




    const STATE_MISMATCH = 6;
    




    const JOIN_FAILURE = 7;
    




    const MIGRATION = 8;
    




    const SIGNAL_CLOSE = 9;
    




    const ROOM_CLOSED = 10;

    private static $valueToName = [
        self::UNKNOWN_REASON => 'UNKNOWN_REASON',
        self::CLIENT_INITIATED => 'CLIENT_INITIATED',
        self::DUPLICATE_IDENTITY => 'DUPLICATE_IDENTITY',
        self::SERVER_SHUTDOWN => 'SERVER_SHUTDOWN',
        self::PARTICIPANT_REMOVED => 'PARTICIPANT_REMOVED',
        self::ROOM_DELETED => 'ROOM_DELETED',
        self::STATE_MISMATCH => 'STATE_MISMATCH',
        self::JOIN_FAILURE => 'JOIN_FAILURE',
        self::MIGRATION => 'MIGRATION',
        self::SIGNAL_CLOSE => 'SIGNAL_CLOSE',
        self::ROOM_CLOSED => 'ROOM_CLOSED',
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

