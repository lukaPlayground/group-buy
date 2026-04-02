<?php

namespace App\Models;

use CodeIgniter\Model;

class BasketModel extends Model
{
    protected $table         = 'gb_baskets';
    protected $primaryKey    = 'code';
    protected $allowedFields = [
        'code', 'goods_no', 'type', 'progress',
        'target_qty', 'current_qty', 'diy_price',
        'benefit_type', 'benefit_value', 'benefit_unit',
        'start_at', 'end_at', 'is_notification',
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';

    public function getList(string $type = '', string $progress = '', string $orderBy = 'created_at', bool $desc = true): array
    {
        $builder = $this->db->table('gb_baskets b')
            ->select('b.*, g.name AS goods_name, g.price AS goods_price, g.image_url')
            ->join('gb_goods g', 'g.no = b.goods_no');

        if ($type !== '') {
            $builder->where('b.type', $type);
        }
        if ($progress !== '') {
            $builder->where('b.progress', $progress);
        }

        $direction = $desc ? 'DESC' : 'ASC';
        $builder->orderBy("b.{$orderBy}", $direction);

        return $builder->get()->getResultArray();
    }

    public function getDetail(string $code): ?array
    {
        return $this->db->table('gb_baskets b')
            ->select('b.*, g.name AS goods_name, g.price AS goods_price, g.image_url')
            ->join('gb_goods g', 'g.no = b.goods_no')
            ->where('b.code', $code)
            ->get()->getRowArray();
    }

    public static function calcAchievementRate(int $current, int $target): int
    {
        if ($target <= 0) return 0;
        return (int) min(100, round($current / $target * 100));
    }
}
