<?php
 

declare(strict_types=1);

namespace Google\Protobuf;

use Twirp\ErrorCode;
use Twirp\Error;




final class TwirpError extends \Exception implements Error
{
    


    private $errorCode;

    


    private $meta = [];

    public function __construct(string $code, string $message, int $exCode = 0, \Throwable $previous = null)
    {
        $this->errorCode = $code;

        parent::__construct($message, $exCode, $previous);
    }

    


    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    


    public function setMeta(string $key, string $value): void
    {
        $this->meta[$key] = $value;
    }

    


    public function getMeta(string $key): string
    {
        if (isset($this->meta[$key])) {
            return $this->meta[$key];
        }

        return '';
    }

    


    public function getMetaMap(): array
    {
        return $this->meta;
    }

    





    public static function newError(string $code, string $msg, \Throwable $previous = null): self
    {
        if (ErrorCode::isValid($code)) {
            return new self($code, $msg, 0, $previous);
        }

        return new self(ErrorCode::Internal, 'invalid error type '.$code, 0, $previous);
    }

    






    public static function errorFrom(\Throwable $e, string $msg = ''): self
    {
        $msg = empty($msg) ? $e->getMessage() : $msg;
         
        $code = is_int($e->getCode()) ? $e->getCode() : 0;

        $err = new self(ErrorCode::Internal, $msg, $code, $e);
        $err->setMeta('cause', $e->getMessage());

        return $err;
    }
}
