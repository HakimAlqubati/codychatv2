<?php
 
 

declare(strict_types=1);

namespace Livekit;






interface Ingress
{
    






    public function CreateIngress(array $ctx, \Livekit\CreateIngressRequest $req): \Livekit\IngressInfo;

    






    public function UpdateIngress(array $ctx, \Livekit\UpdateIngressRequest $req): \Livekit\IngressInfo;

    






    public function ListIngress(array $ctx, \Livekit\ListIngressRequest $req): \Livekit\ListIngressResponse;

    






    public function DeleteIngress(array $ctx, \Livekit\DeleteIngressRequest $req): \Livekit\IngressInfo;
}
