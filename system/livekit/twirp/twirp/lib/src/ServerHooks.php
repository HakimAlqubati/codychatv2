<?php

namespace Twirp;





















interface ServerHooks
{
    





    public function requestReceived(array $ctx): array;

    





    public function requestRouted(array $ctx): array;

    





    public function responsePrepared(array $ctx): array;

    






    public function responseSent(array $ctx): void;

    



    public function error(array $ctx, \Throwable $error): array;
}
