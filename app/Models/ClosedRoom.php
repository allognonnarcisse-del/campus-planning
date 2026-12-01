<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['room', 'reason'])]
class ClosedRoom extends Model
{
    public static function isClosed(string $room): bool
    {
        return static::query()->where('room', $room)->exists();
    }
}
