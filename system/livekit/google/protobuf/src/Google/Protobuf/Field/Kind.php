<?php
 
 

namespace Google\Protobuf\Field;

use UnexpectedValueException;






class Kind
{
    




    const TYPE_UNKNOWN = 0;
    




    const TYPE_DOUBLE = 1;
    




    const TYPE_FLOAT = 2;
    




    const TYPE_INT64 = 3;
    




    const TYPE_UINT64 = 4;
    




    const TYPE_INT32 = 5;
    




    const TYPE_FIXED64 = 6;
    




    const TYPE_FIXED32 = 7;
    




    const TYPE_BOOL = 8;
    




    const TYPE_STRING = 9;
    




    const TYPE_GROUP = 10;
    




    const TYPE_MESSAGE = 11;
    




    const TYPE_BYTES = 12;
    




    const TYPE_UINT32 = 13;
    




    const TYPE_ENUM = 14;
    




    const TYPE_SFIXED32 = 15;
    




    const TYPE_SFIXED64 = 16;
    




    const TYPE_SINT32 = 17;
    




    const TYPE_SINT64 = 18;

    private static $valueToName = [
        self::TYPE_UNKNOWN => 'TYPE_UNKNOWN',
        self::TYPE_DOUBLE => 'TYPE_DOUBLE',
        self::TYPE_FLOAT => 'TYPE_FLOAT',
        self::TYPE_INT64 => 'TYPE_INT64',
        self::TYPE_UINT64 => 'TYPE_UINT64',
        self::TYPE_INT32 => 'TYPE_INT32',
        self::TYPE_FIXED64 => 'TYPE_FIXED64',
        self::TYPE_FIXED32 => 'TYPE_FIXED32',
        self::TYPE_BOOL => 'TYPE_BOOL',
        self::TYPE_STRING => 'TYPE_STRING',
        self::TYPE_GROUP => 'TYPE_GROUP',
        self::TYPE_MESSAGE => 'TYPE_MESSAGE',
        self::TYPE_BYTES => 'TYPE_BYTES',
        self::TYPE_UINT32 => 'TYPE_UINT32',
        self::TYPE_ENUM => 'TYPE_ENUM',
        self::TYPE_SFIXED32 => 'TYPE_SFIXED32',
        self::TYPE_SFIXED64 => 'TYPE_SFIXED64',
        self::TYPE_SINT32 => 'TYPE_SINT32',
        self::TYPE_SINT64 => 'TYPE_SINT64',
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

 
class_alias(Kind::class, \Google\Protobuf\Field_Kind::class);

