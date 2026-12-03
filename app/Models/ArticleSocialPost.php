<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleSocialPost extends Model
{
    protected $fillable = ['article_id', 'platform', 'tweet_id', 'handle', 'source_url', 'display_name', 'excerpt', 'posted_at', 'position'];

    protected function casts(): array
    {
        return ['posted_at' => 'datetime'];
    }

    public function url(): string
    {
        if (is_string($this->source_url) && $this->source_url !== '') {
            return $this->source_url;
        }

        return 'https://x.com/'.$this->handle.'/status/'.$this->tweet_id;
    }
}
