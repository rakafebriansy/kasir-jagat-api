<?php

namespace App\Modules\Backup\Models;

use Illuminate\Database\Eloquent\Model;

class BackupSetting extends Model
{
    protected $table = 'backup_settings';
    
    protected $primaryKey = 'id';
    
    public $incrementing = false;
    
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'backup_target',
        'backup_frequency',
        'backup_day',
        'backup_hour',
        'backup_minute',
        'secret_key',
        'google_drive_folder_id',
        'google_service_account_json',
    ];

    protected $casts = [
        'backup_hour' => 'integer',
        'backup_minute' => 'integer',
    ];
}
