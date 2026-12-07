<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class VideoCodec
{
    


    const DEFAULT_VC = 0;
    


    const H264_BASELINE = 1;
    


    const H264_MAIN = 2;
    


    const H264_HIGH = 3;
    


    const VP8 = 4;

    private static $valueToName = [
        self::DEFAULT_VC => 'DEFAULT_VC',
        self::H264_BASELINE => 'H264_BASELINE',
        self::H264_MAIN => 'H264_MAIN',
        self::H264_HIGH => 'H264_HIGH',
        self::VP8 => 'VP8',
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

