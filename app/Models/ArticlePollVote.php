<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticlePollVote extends Model
{
    protected $fillable = ['article_id', 'option', 'voter_hash', 'ip_hash'];
}
