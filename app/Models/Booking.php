<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = ['guest_name', 'email', 'phone', 'room_category_id', 'from_date', 'to_date', 'nights', 'base_price_total', 'final_price_total', 'reference'];

    public function roomCategory()
    {
        return $this->belongsTo(RoomCategory::class, 'room_category_id');
    }
}
