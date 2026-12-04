<?php
 
 

namespace Livekit;

use UnexpectedValueException;




class AudioTrackFeature
{
    


    const TF_STEREO = 0;
    


    const TF_NO_DTX = 1;
    


    const TF_AUTO_GAIN_CONTROL = 2;
    


    const TF_ECHO_CANCELLATION = 3;
    


    const TF_NOISE_SUPPRESSION = 4;
    


    const TF_ENHANCED_NOISE_CANCELLATION = 5;

    private static $valueToName = [
        self::TF_STEREO => 'TF_STEREO',
        self::TF_NO_DTX => 'TF_NO_DTX',
        self::TF_AUTO_GAIN_CONTROL => 'TF_AUTO_GAIN_CONTROL',
        self::TF_ECHO_CANCELLATION => 'TF_ECHO_CANCELLATION',
        self::TF_NOISE_SUPPRESSION => 'TF_NOISE_SUPPRESSION',
        self::TF_ENHANCED_NOISE_CANCELLATION => 'TF_ENHANCED_NOISE_CANCELLATION',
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

