<?php

namespace App\WhatsApp\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class Connection extends Model
{
    protected $fillable = [
        'tenant_id',
        'name',
        'db_driver',
        'db_host',
        'db_port',
        'db_name',
        'db_username',
        'db_password',
        'db_table',
        'column_map',
        'poll_interval_sec',
        'whatsapp_number',
        'whatsapp_session_id',
        'qr_code',
        'whatsapp_status',
        'is_active',
    ];

    protected $casts = [
        'column_map' => 'array',
        'is_active'  => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(\App\Core\Models\Tenant::class);
    }

    public function setDbPasswordAttribute(?string $value): void
    {
        if (!empty($value)) {
            $this->attributes['db_password'] = Crypt::encryptString($value);
        } else {
            $this->attributes['db_password'] = '';
        }
    }

    public function getDbPasswordAttribute(?string $value): string
    {
        if (empty($value)) return '';
        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return '';
        }
    }

    public function connectToDatabase(): void
    {
        if ($this->db_driver === 'oracle') {
            $dsn = "oci:dbname=//{$this->db_host}:{$this->db_port}/{$this->db_name};charset=AL32UTF8";
            $pdo = new \PDO($dsn, $this->db_username, $this->db_password);
            DB::purge('dynamic');
            app('db')->extend('dynamic', function () use ($pdo) {
                return new \Illuminate\Database\Connection($pdo);
            });
            return;
        } elseif ($this->db_driver === 'sqlsrv') {
            config([
                'database.connections.dynamic' => [
                    'driver'   => 'sqlsrv',
                    'host'     => $this->db_host,
                    'port'     => $this->db_port,
                    'database' => $this->db_name,
                    'username' => $this->db_username,
                    'password' => $this->db_password,
                    'charset'  => 'utf8',
                    'prefix'   => '',
                ]
            ]);
        } elseif ($this->db_driver === 'pgsql') {
            config([
                'database.connections.dynamic' => [
                    'driver'   => 'pgsql',
                    'host'     => $this->db_host,
                    'port'     => $this->db_port,
                    'database' => $this->db_name,
                    'username' => $this->db_username,
                    'password' => $this->db_password,
                    'charset'  => 'utf8',
                    'prefix'   => '',
                ]
            ]);
        } else {
            config([
                'database.connections.dynamic' => [
                    'driver'    => $this->db_driver,
                    'host'      => $this->db_host,
                    'port'      => $this->db_port,
                    'database'  => $this->db_name,
                    'username'  => $this->db_username,
                    'password'  => $this->db_password,
                    'charset'   => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix'    => '',
                ]
            ]);
        }

        DB::purge('dynamic');
        DB::reconnect('dynamic');
    }

    public function getSessionId(): string
    {
        return 'connection_' . $this->id;
    }
}
