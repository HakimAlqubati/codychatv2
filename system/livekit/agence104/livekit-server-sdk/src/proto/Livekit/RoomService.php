<?php
 
 

declare(strict_types=1);

namespace Livekit;







interface RoomService
{
    







    public function CreateRoom(array $ctx, \Livekit\CreateRoomRequest $req): \Livekit\Room;

    






    public function ListRooms(array $ctx, \Livekit\ListRoomsRequest $req): \Livekit\ListRoomsResponse;

    







    public function DeleteRoom(array $ctx, \Livekit\DeleteRoomRequest $req): \Livekit\DeleteRoomResponse;

    






    public function ListParticipants(array $ctx, \Livekit\ListParticipantsRequest $req): \Livekit\ListParticipantsResponse;

    






    public function GetParticipant(array $ctx, \Livekit\RoomParticipantIdentity $req): \Livekit\ParticipantInfo;

    






    public function RemoveParticipant(array $ctx, \Livekit\RoomParticipantIdentity $req): \Livekit\RemoveParticipantResponse;

    






    public function MutePublishedTrack(array $ctx, \Livekit\MuteRoomTrackRequest $req): \Livekit\MuteRoomTrackResponse;

    






    public function UpdateParticipant(array $ctx, \Livekit\UpdateParticipantRequest $req): \Livekit\ParticipantInfo;

    






    public function UpdateSubscriptions(array $ctx, \Livekit\UpdateSubscriptionsRequest $req): \Livekit\UpdateSubscriptionsResponse;

    






    public function SendData(array $ctx, \Livekit\SendDataRequest $req): \Livekit\SendDataResponse;

    






    public function UpdateRoomMetadata(array $ctx, \Livekit\UpdateRoomMetadataRequest $req): \Livekit\Room;
}
