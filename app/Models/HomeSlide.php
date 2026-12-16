<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeSlide extends Model
{
    public const SLOTS = [
        'gioi-thieu' => ['Giới thiệu nhà thuốc', 'images/hero-pharmacy.jpg'],
        'theo-doi-suc-khoe' => ['Theo dõi sức khỏe tại nhà', 'images/hero-home-monitor.jpg'],
    ];

    protected $primaryKey = 'slide';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['slide', 'image_path'];
}
