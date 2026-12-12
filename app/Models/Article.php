<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $fillable = ['title', 'slug', 'topic', 'excerpt', 'body', 'published'];

    protected $casts = ['published' => 'boolean'];

    public function coverImage(): ?string
    {
        return config('health-articles.photos.'.$this->slug) ? 'images/articles/pexels/'.$this->slug.'.webp' : null;
    }
}
