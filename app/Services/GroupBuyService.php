<?php

namespace App\Services;

use App\Models\ApplyModel;
use App\Models\BasketModel;
use App\Models\SettingsModel;

class GroupBuyService
{
    const STATUS_AWAITING_START   = '01';
    const STATUS_CANCELLED_BEFORE = '02';
    const STATUS_IN_PROGRESS      = '03';
    const STATUS_FORCE_CANCELLED  = '04';
    const STATUS_FORCE_COMPLETED  = '05';
    const STATUS_GOAL_FAILED      = '06';
    const STATUS_PAYMENT_WAITING  = '07';
    const STATUS_PAYMENT_SUCCESS  = '08';
    const STATUS_PAYMENT_FAILED   = '09';

    private static array $progressLabels = [
        '01' => '시작대기',
        '02' => '시작전취소',
        '03' => '진행중',
        '04' => '강제취소',
        '05' => '강제완료',
        '06' => '미달성실패',
        '07' => '결제대기',
        '08' => '결제성공',
        '09' => '달성후실패',
    ];

    public function __construct(
        private BasketModel $basketModel,
        private ApplyModel $applyModel,
        private SettingsModel $settingsModel
    ) {}

    public function apply(array $basket, int $memNo): array
    {
        if ($basket['progress'] !== self::STATUS_IN_PROGRESS) {
            return ['success' => false, 'message' => '신청 가능한 공구가 아닙니다.'];
        }

        $existing = $this->applyModel->findActive($basket['code'], $memNo);
        if ($existing) {
            return ['success' => false, 'message' => '이미 신청한 공구입니다.'];
        }

        $this->applyModel->insert([
            'basket_code' => $basket['code'],
            'mem_no'      => $memNo,
            'status'      => '01',
            'pay_status'  => '01',
        ]);

        $this->basketModel->set('current_qty', 'current_qty + 1', false)
                          ->where('code', $basket['code'])
                          ->update();

        return ['success' => true, 'message' => '신청이 완료되었습니다.'];
    }

    public function cancel(array $apply): array
    {
        if ($apply['pay_status'] === '02') {
            return ['success' => false, 'message' => '결제 완료 건은 취소할 수 없습니다.'];
        }
        if ($apply['status'] === '02') {
            return ['success' => false, 'message' => '이미 취소된 신청입니다.'];
        }

        $this->applyModel->update($apply['reg_no'], ['status' => '02', 'pay_status' => '04']);
        $this->basketModel->set('current_qty', 'current_qty - 1', false)
                          ->where('code', $apply['basket_code'])
                          ->update();

        return ['success' => true, 'message' => '신청이 취소되었습니다.'];
    }

    public function validateDiyPrice(int $goodsPrice, int $diyPrice, int $maxRate): array
    {
        if ($goodsPrice <= 0) {
            return ['valid' => false, 'message' => '상품 가격이 유효하지 않습니다.'];
        }
        $rate = ($goodsPrice - $diyPrice) / $goodsPrice * 100;
        if ($rate > $maxRate) {
            return ['valid' => false, 'message' => "최대 할인율({$maxRate}%)을 초과했습니다. (현재 " . round($rate, 1) . "%)"];
        }
        return ['valid' => true];
    }

    public static function getProgressLabel(string $code): string
    {
        return self::$progressLabels[$code] ?? '알 수 없음';
    }

    public function updateProgress(string $code, string $newProgress): array
    {
        $basket = $this->basketModel->find($code);
        if (! $basket) {
            return ['success' => false, 'message' => '공구를 찾을 수 없습니다.'];
        }

        $current = $basket['progress'];
        $allowed = [
            self::STATUS_AWAITING_START => [self::STATUS_IN_PROGRESS, self::STATUS_CANCELLED_BEFORE],
            self::STATUS_IN_PROGRESS    => [self::STATUS_FORCE_CANCELLED, self::STATUS_FORCE_COMPLETED],
        ];

        if (! isset($allowed[$current]) || ! in_array($newProgress, $allowed[$current], true)) {
            return ['success' => false, 'message' => '허용되지 않는 상태 전환입니다.'];
        }

        $this->basketModel->update($code, ['progress' => $newProgress]);
        return ['success' => true, 'message' => '상태가 변경되었습니다.'];
    }
}
