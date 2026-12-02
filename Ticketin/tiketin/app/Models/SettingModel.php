<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingModel extends Model
{
    protected $table          = 'settings';
    protected $primaryKey     = 'key';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;
    protected $allowedFields  = ['key', 'value', 'updated_at'];

    protected $useAutoIncrement = false;

    private static ?array $cache = null;

    public const DEFAULTS = [
        'app_name'         => 'Tiketin',
        'support_email'    => 'bantuan@tiketin.id',
        'support_phone'    => '021-555-0123',
        'payment_expiry'   => '15',
        'admin_fee'        => '5000',
        'max_per_order'    => '5',
        'require_approval' => '1',
        'notify_eticket'   => '1',
        'notify_reminder'  => '1',
        'notify_h1'        => '0',
        'notify_lowstock'  => '1',
    ];

    public function get(string $key): string
    {
        self::$cache ??= array_merge(self::DEFAULTS, array_column($this->findAll(), 'value', 'key'));

        return (string) (self::$cache[$key] ?? '');
    }

    public function put(array $values): void
    {
        foreach ($values as $k => $v) {
            if (array_key_exists($k, self::DEFAULTS)) {
                $this->db->table('settings')->replace(['key' => $k, 'value' => (string) $v, 'updated_at' => date('Y-m-d H:i:s')]);
            }
        }
        self::$cache = null;
    }
}
