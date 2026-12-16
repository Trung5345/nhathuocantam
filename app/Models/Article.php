<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $fillable = ['title', 'slug', 'topic', 'excerpt', 'body', 'published'];

    protected $casts = ['published' => 'boolean'];

    public function coverImage(): ?string
    {
        if ($this->cover_path) {
            return route('articles.cover', $this, absolute: false);
        }

        $photoKey = $this->coverPhotoKey();

        return $photoKey ? 'images/articles/pexels/'.$photoKey.'.webp' : null;
    }

    public function coverPhotoKey(): ?string
    {
        $photoKey = config('health-articles.covers.'.$this->slug, $this->slug);

        return config('health-articles.photos.'.$photoKey) ? $photoKey : null;
    }
}
