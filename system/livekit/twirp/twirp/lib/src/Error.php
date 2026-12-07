<?php

declare(strict_types=1);

namespace Twirp;




interface Error extends \Throwable
{
    






    public function getErrorCode(): string;

    


    public function setMeta(string $key, string $value): void;

    




    public function getMeta(string $key): string;

    


    public function getMetaMap(): array;
}
