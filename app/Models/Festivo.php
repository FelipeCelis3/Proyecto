<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Festivo extends Model
{
    use HasFactory;

    protected $table = 'festivos';

    protected $fillable = [
        'fecha',
        'nombre',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
        ];
    }
}
