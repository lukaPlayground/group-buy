<?php

namespace App\Commands;

use App\Models\ApplyModel;
use App\Models\BasketModel;
use App\Services\GroupBuyService;
use App\Services\Mock\SmsMock;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BasketStatusBatch extends BaseCommand
{
    protected $group       = 'GroupBuy';
    protected $name        = 'basket:batch';
    protected $description = '진행중 공구 중 마감된 것의 상태를 자동 전환합니다.';

    public function run(array $params): void
    {
        $basketModel = new BasketModel();
        $applyModel  = new ApplyModel();

        $expired = $basketModel->db->table('gb_baskets b')
            ->select('b.*, g.name AS goods_name')
            ->join('gb_goods g', 'g.no = b.goods_no')
            ->where('b.progress', GroupBuyService::STATUS_IN_PROGRESS)
            ->where('b.end_at <=', date('Y-m-d H:i:s'))
            ->get()->getResultArray();

        if (empty($expired)) {
            CLI::write('처리할 마감 공구가 없습니다.', 'yellow');
            return;
        }

        foreach ($expired as $basket) {
            $applies = $applyModel->getByBasket($basket['code']);

            if ($basket['current_qty'] >= $basket['target_qty']) {
                $basketModel->update($basket['code'], ['progress' => GroupBuyService::STATUS_PAYMENT_WAITING]);
                foreach ($applies as $apply) {
                    SmsMock::send($apply['email'], 'basket_complete', ['goods' => $basket['goods_name']]);
                }
                CLI::write("[달성] {$basket['code']} → 결제대기(07)", 'green');
            } else {
                $basketModel->update($basket['code'], ['progress' => GroupBuyService::STATUS_GOAL_FAILED]);
                $applyModel->where('basket_code', $basket['code'])
                           ->where('status', '01')
                           ->set(['status' => '02'])
                           ->update();
                foreach ($applies as $apply) {
                    SmsMock::send($apply['email'], 'basket_fail', ['goods' => $basket['goods_name']]);
                }
                CLI::write("[미달성] {$basket['code']} → 미달성실패(06)", 'red');
            }
        }

        CLI::write('배치 완료.', 'cyan');
    }
}
