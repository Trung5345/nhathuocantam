<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeSlide extends Model
{
    public const SLOTS = [
        'gioi-thieu' => ['Giới thiệu nhà thuốc', 'images/hero-pharmacy.jpg', 'primary'],
        'tu-van-don-thuoc' => ['Tư vấn đơn thuốc', 'images/campaign-care.webp', 'primary'],
        'uu-dai' => ['Mua hàng và ưu đãi', 'images/campaign-offer.webp', 'secondary'],
        'theo-doi-suc-khoe' => ['Theo dõi sức khỏe tại nhà', 'images/hero-home-monitor.jpg', 'secondary'],
    ];

    public const GROUPS = [
        'primary' => 'Banner chính',
        'secondary' => 'Banner phụ',
    ];

    protected $primaryKey = 'slide';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['slide', 'image_path', 'carousel', 'title'];
}
