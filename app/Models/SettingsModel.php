<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingsModel extends Model
{
    protected $table         = 'gb_settings';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['cost_rate_max'];
    protected $useTimestamps = true;
    protected $createdField  = '';
    protected $updatedField  = 'updated_at';

    public function getSettings(): array
    {
        return $this->first() ?? ['id' => 1, 'cost_rate_max' => 30];
    }
}
