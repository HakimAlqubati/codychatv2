<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class EncodingOptionsPreset
{
    




    const H264_720P_30 = 0;
    




    const H264_720P_60 = 1;
    




    const H264_1080P_30 = 2;
    




    const H264_1080P_60 = 3;
    




    const PORTRAIT_H264_720P_30 = 4;
    




    const PORTRAIT_H264_720P_60 = 5;
    




    const PORTRAIT_H264_1080P_30 = 6;
    




    const PORTRAIT_H264_1080P_60 = 7;

    private static $valueToName = [
        self::H264_720P_30 => 'H264_720P_30',
        self::H264_720P_60 => 'H264_720P_60',
        self::H264_1080P_30 => 'H264_1080P_30',
        self::H264_1080P_60 => 'H264_1080P_60',
        self::PORTRAIT_H264_720P_30 => 'PORTRAIT_H264_720P_30',
        self::PORTRAIT_H264_720P_60 => 'PORTRAIT_H264_720P_60',
        self::PORTRAIT_H264_1080P_30 => 'PORTRAIT_H264_1080P_30',
        self::PORTRAIT_H264_1080P_60 => 'PORTRAIT_H264_1080P_60',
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

