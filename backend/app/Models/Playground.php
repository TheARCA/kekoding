<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Playground extends Model
{
    protected $fillable = ['title', 'html', 'css', 'javascript', 'lesson_id'];

    protected function casts(): array
    {
        return ['lesson_id' => 'integer'];
    }

    protected $attributes = ['html' => '', 'css' => '', 'javascript' => ''];
}
