<?php
 
 

namespace Livekit;

use UnexpectedValueException;






class MetricLabel
{
    




    const AGENTS_LLM_TTFT = 0;
    




    const AGENTS_STT_TTFT = 1;
    




    const AGENTS_TTS_TTFB = 2;
    


    const METRIC_LABEL_MAX_VALUE = 512;

    private static $valueToName = [
        self::AGENTS_LLM_TTFT => 'AGENTS_LLM_TTFT',
        self::AGENTS_STT_TTFT => 'AGENTS_STT_TTFT',
        self::AGENTS_TTS_TTFB => 'AGENTS_TTS_TTFB',
        self::METRIC_LABEL_MAX_VALUE => 'METRIC_LABEL_MAX_VALUE',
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

