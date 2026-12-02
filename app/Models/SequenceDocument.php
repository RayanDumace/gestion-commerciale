<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SequenceDocument extends Model
{
    use HasFactory;

    protected $table = 'sequences_documents';

    protected $fillable = [
        'type',
        'scope_key',
        'next_value',
    ];

    protected $casts = [
        'next_value' => 'integer',
    ];
}
