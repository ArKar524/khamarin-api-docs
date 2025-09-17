<?php

namespace Khamarin\ApiDocs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApiListRegister extends Model
{
    use HasFactory;

    protected $fillable = [
        'api_provider_id',
        'endpoint_url',
        'http_method',
        'description',
        'body_data',
        'response_example',
        'is_active',
        'is_deprecated',
    ];

    protected $casts = [
        'body_data' => 'array',
        'response_example' => 'array',
        'is_active' => 'boolean',
        'is_deprecated' => 'boolean',
    ];

    public function parameters()
    {
        return $this->hasMany(ApiParameter::class);
    }

    public function apiProvider()
    {
        return $this->belongsTo(ApiProvider::class);
    }

    protected static function booted()
    {
        static::deleting(function ($register) {
            $register->parameters()->delete();
        });
    }
}
