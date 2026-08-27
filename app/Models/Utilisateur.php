<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Utilisateur extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nom',
        'login',
        'password',
        'log',
        'privilege',
        'access'
    ];

    protected $hidden = [
        'password'
    ];

    protected $casts = [
        'access' => 'array'
    ];
}