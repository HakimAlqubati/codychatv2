<?php

declare(strict_types=1);

namespace Twirp;





final class ErrorCode
{
     
    public const Canceled = 'canceled';

     
     
    public const Unknown = 'unknown';

     
     
     
     
    public const InvalidArgument = 'invalid_argument';

     
     
     
    public const DeadlineExceeded = 'deadline_exceeded';

     
    public const NotFound = 'not_found';

     
     
     
     
    public const BadRoute = 'bad_route';

     
     
    public const AlreadyExists = 'already_exists';

     
     
     
    public const PermissionDenied = 'permission_denied';

     
     
    public const Unauthenticated = 'unauthenticated';

     
     
    public const ResourceExhausted = 'resource_exhausted';

     
     
     
     
    public const FailedPrecondition = 'failed_precondition';

     
     
    public const Aborted = 'aborted';

     
     
     
     
     
     
     
     
     
     
    public const OutOfRange = 'out_of_range';

     
     
    public const Unimplemented = 'unimplemented';

     
     
     
     
     
    public const Internal = 'internal';

     
     
     
    public const Unavailable = 'unavailable';

     
    public const DataLoss = 'data_loss';

     
     
    public const NoError = '';

    




    public static function serverHTTPStatusFromErrorCode(string $code): int
    {
        switch ($code) {
            case self::Canceled:
                return 408;  
            case self::Unknown:
                return 500;  
            case self::InvalidArgument:
                return 400;  
            case self::DeadlineExceeded:
                return 408;  
            case self::NotFound:
                return 404;  
            case self::BadRoute:
                return 404;  
            case self::AlreadyExists:
                return 409;  
            case self::PermissionDenied:
                return 403;  
            case self::Unauthenticated:
                return 401;  
            case self::ResourceExhausted:
                return 429;  
            case self::FailedPrecondition:
                return 412;  
            case self::Aborted:
                return 409;  
            case self::OutOfRange:
                return 400;  
            case self::Unimplemented:
                return 501;  
            case self::Internal:
                return 500;  
            case self::Unavailable:
                return 503;  
            case self::DataLoss:
                return 500;  
            case self::NoError:
                return 200;  
            default:
                return 0;  
        }
    }

    


    public static function isValid(string $code): bool
    {
        return self::serverHTTPStatusFromErrorCode($code) != 0;
    }
}
