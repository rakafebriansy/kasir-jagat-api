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
        'telegram_bot_token',
        'telegram_chat_id',
    ];

    protected $appends = [
        'has_bot_token',
        'has_chat_id'
    ];

    public function getHasBotTokenAttribute()
    {
        return !empty($this->telegram_bot_token);
    }

    public function getHasChatIdAttribute()
    {
        return !empty($this->telegram_chat_id);
    }

    protected $casts = [
        'backup_hour' => 'integer',
        'backup_minute' => 'integer',
    ];
}
