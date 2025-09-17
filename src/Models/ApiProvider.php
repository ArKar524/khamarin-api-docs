<?php

namespace Khamarin\ApiDocs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApiProvider extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function apiListRegisters()
    {
        return $this->hasMany(ApiListRegister::class);
    }

    protected static function booted()
    {
        static::deleting(function ($provider) {
            $provider->apiListRegisters()->each(function ($register) {
                $register->delete();
            });
        });
    }
}
