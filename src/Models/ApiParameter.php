<?php

namespace Khamarin\ApiDocs\Models;

use Illuminate\Database\Eloquent\Model;

class ApiParameter extends Model
{
    protected $fillable = [
        'api_list_register_id',
        'name',
        'in',
        'type',
        'required',
        'example',
        'description',
    ];

    protected $casts = [
        'required' => 'boolean',
    ];

    public function endpoint()
    {
        return $this->belongsTo(ApiListRegister::class);
    }
}
