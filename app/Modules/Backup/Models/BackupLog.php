<?php

namespace App\Modules\Backup\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class BackupLog extends Model
{
    use HasUuids;

    protected $table = 'backup_logs';

    protected $fillable = [
        'id',
        'filename',
        'target',
        'status',
        'size_bytes',
        'error_message',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
    ];
}
