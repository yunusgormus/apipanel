<?php

namespace App\WhatsApp\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappMessage extends Model
{
    protected $connection = 'tenant';
    public $timestamps    = false;
    public $guarded       = [];

    public static string $staticTable = 'whatsapp_messages';

    public function getTable(): string
    {
        return static::$staticTable;
    }
}
