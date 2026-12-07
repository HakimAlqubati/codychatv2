<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class IngressVideoEncodingPreset
{
    




    const H264_720P_30FPS_3_LAYERS = 0;
    




    const H264_1080P_30FPS_3_LAYERS = 1;
    




    const H264_540P_25FPS_2_LAYERS = 2;
    




    const H264_720P_30FPS_1_LAYER = 3;
    




    const H264_1080P_30FPS_1_LAYER = 4;
    




    const H264_720P_30FPS_3_LAYERS_HIGH_MOTION = 5;
    




    const H264_1080P_30FPS_3_LAYERS_HIGH_MOTION = 6;
    




    const H264_540P_25FPS_2_LAYERS_HIGH_MOTION = 7;
    




    const H264_720P_30FPS_1_LAYER_HIGH_MOTION = 8;
    




    const H264_1080P_30FPS_1_LAYER_HIGH_MOTION = 9;

    private static $valueToName = [
        self::H264_720P_30FPS_3_LAYERS => 'H264_720P_30FPS_3_LAYERS',
        self::H264_1080P_30FPS_3_LAYERS => 'H264_1080P_30FPS_3_LAYERS',
        self::H264_540P_25FPS_2_LAYERS => 'H264_540P_25FPS_2_LAYERS',
        self::H264_720P_30FPS_1_LAYER => 'H264_720P_30FPS_1_LAYER',
        self::H264_1080P_30FPS_1_LAYER => 'H264_1080P_30FPS_1_LAYER',
        self::H264_720P_30FPS_3_LAYERS_HIGH_MOTION => 'H264_720P_30FPS_3_LAYERS_HIGH_MOTION',
        self::H264_1080P_30FPS_3_LAYERS_HIGH_MOTION => 'H264_1080P_30FPS_3_LAYERS_HIGH_MOTION',
        self::H264_540P_25FPS_2_LAYERS_HIGH_MOTION => 'H264_540P_25FPS_2_LAYERS_HIGH_MOTION',
        self::H264_720P_30FPS_1_LAYER_HIGH_MOTION => 'H264_720P_30FPS_1_LAYER_HIGH_MOTION',
        self::H264_1080P_30FPS_1_LAYER_HIGH_MOTION => 'H264_1080P_30FPS_1_LAYER_HIGH_MOTION',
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

