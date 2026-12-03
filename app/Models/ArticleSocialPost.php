<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleSocialPost extends Model
{
    protected $fillable = ['article_id', 'tweet_id', 'handle', 'position'];

    public function url(): string
    {
        return 'https://x.com/'.$this->handle.'/status/'.$this->tweet_id;
    }
}
