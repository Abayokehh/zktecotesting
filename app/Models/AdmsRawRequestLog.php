<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmsRawRequestLog extends Model
{
    protected $table = 'adms_raw_request_log';

    protected $fillable = [
        'device_sn',
        'device_ip',
        'http_method',
        'endpoint',
        'query_string',
        'headers',
        'body',
        'body_size',
        'table_type',
        'parsed_records',
        'push_ver',
        'response_sent',
        'processing_ms',
    ];
}
