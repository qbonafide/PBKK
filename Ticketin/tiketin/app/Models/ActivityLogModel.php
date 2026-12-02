<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table          = 'activity_logs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;
    protected $allowedFields  = ['user_id', 'activity', 'description', 'ip_address', 'user_agent', 'created_at'];

    /** Catat aktivitas penting (NFR-015). */
    public function record(?int $userId, string $activity, string $description = ''): void
    {
        $req = service('request');
        $this->insert([
            'user_id'     => $userId,
            'activity'    => $activity,
            'description' => mb_substr($description, 0, 255),
            'ip_address'  => method_exists($req, 'getIPAddress') ? $req->getIPAddress() : null,
            'user_agent'  => method_exists($req, 'getUserAgent') ? mb_substr((string) $req->getUserAgent(), 0, 255) : null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
