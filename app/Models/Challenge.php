<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Challenge extends Model
{
    protected $fillable = [
        'title',
        'difficulty',
        'description',
        'erd_mermaid',
        'expected_schema',
    ];

    protected $casts = [
        'expected_schema' => 'array',
    ];
}