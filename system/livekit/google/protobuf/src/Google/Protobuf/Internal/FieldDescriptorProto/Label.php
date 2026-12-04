<?php
 
 

namespace Google\Protobuf\Internal\FieldDescriptorProto;

use UnexpectedValueException;




class Label
{
    




    const LABEL_OPTIONAL = 1;
    


    const LABEL_REQUIRED = 2;
    


    const LABEL_REPEATED = 3;

    private static $valueToName = [
        self::LABEL_OPTIONAL => 'LABEL_OPTIONAL',
        self::LABEL_REQUIRED => 'LABEL_REQUIRED',
        self::LABEL_REPEATED => 'LABEL_REPEATED',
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

 
class_alias(Label::class, \Google\Protobuf\Internal\FieldDescriptorProto_Label::class);

