<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Utilisateur extends Model
{
    use HasFactory, HasSyncUuid, Notifiable;

    protected $fillable = [
        'nom',
        'login',
        'password',
        'log',
        'privilege',
        'access',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'access' => 'array',
    ];
}
