<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class SegmentedFileProtocol
{
    


    const DEFAULT_SEGMENTED_FILE_PROTOCOL = 0;
    


    const HLS_PROTOCOL = 1;

    private static $valueToName = [
        self::DEFAULT_SEGMENTED_FILE_PROTOCOL => 'DEFAULT_SEGMENTED_FILE_PROTOCOL',
        self::HLS_PROTOCOL => 'HLS_PROTOCOL',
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

