<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'host',
        'ip',
        'api_request_object',
        'api_response_object',
        'api_url',
        'duration',
        'received_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration' => 'string',
            'received_at' => 'immutable_datetime',
        ];
    }
}
