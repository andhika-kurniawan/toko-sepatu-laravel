<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class ShoeSize extends Model
{
    use hasFactory, SoftDeletes;

    protected $fillable = [
        'shoe_id',
        'size',
    ];
}
