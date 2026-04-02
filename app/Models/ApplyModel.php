<?php

namespace App\Models;

use CodeIgniter\Model;

class ApplyModel extends Model
{
    protected $table         = 'gb_applies';
    protected $primaryKey    = 'reg_no';
    protected $allowedFields = [
        'basket_code', 'mem_no', 'status', 'pay_status', 'order_no', 'card_no',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'applied_at';
    protected $updatedField  = '';

    public function findActive(string $basketCode, int $memNo): ?array
    {
        return $this->where('basket_code', $basketCode)
                    ->where('mem_no', $memNo)
                    ->where('status', '01')
                    ->first();
    }

    public function getByBasket(string $basketCode): array
    {
        return $this->db->table('gb_applies a')
            ->select('a.*, u.name AS mem_name, u.email')
            ->join('users u', 'u.id = a.mem_no')
            ->where('a.basket_code', $basketCode)
            ->get()->getResultArray();
    }
}
