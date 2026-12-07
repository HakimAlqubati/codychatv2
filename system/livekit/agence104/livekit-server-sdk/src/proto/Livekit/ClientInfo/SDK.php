<?php
 
 

namespace Livekit\ClientInfo;

use UnexpectedValueException;




class SDK
{
    


    const UNKNOWN = 0;
    


    const JS = 1;
    


    const SWIFT = 2;
    


    const ANDROID = 3;
    


    const FLUTTER = 4;
    


    const GO = 5;
    


    const UNITY = 6;
    


    const REACT_NATIVE = 7;
    


    const RUST = 8;
    


    const PYTHON = 9;
    


    const CPP = 10;
    


    const UNITY_WEB = 11;
    


    const NODE = 12;

    private static $valueToName = [
        self::UNKNOWN => 'UNKNOWN',
        self::JS => 'JS',
        self::SWIFT => 'SWIFT',
        self::ANDROID => 'ANDROID',
        self::FLUTTER => 'FLUTTER',
        self::GO => 'GO',
        self::UNITY => 'UNITY',
        self::REACT_NATIVE => 'REACT_NATIVE',
        self::RUST => 'RUST',
        self::PYTHON => 'PYTHON',
        self::CPP => 'CPP',
        self::UNITY_WEB => 'UNITY_WEB',
        self::NODE => 'NODE',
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

 
class_alias(SDK::class, \Livekit\ClientInfo_SDK::class);

