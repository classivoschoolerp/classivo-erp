<?php

namespace Classivo\Hostel\Exceptions;

use RuntimeException;

class RoomCapacityExceededException extends RuntimeException
{
    public static function forRoom(string $roomNo, int $capacity): self
    {
        return new self(__('classivo-hostel::hostel.errors.room_full', ['room' => $roomNo, 'capacity' => $capacity]));
    }
}
