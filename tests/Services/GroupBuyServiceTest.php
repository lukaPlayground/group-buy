<?php

namespace Tests\Services;

use App\Models\ApplyModel;
use App\Models\BasketModel;
use App\Models\SettingsModel;
use App\Services\GroupBuyService;
use CodeIgniter\Test\CIUnitTestCase;

class GroupBuyServiceTest extends CIUnitTestCase
{
    private GroupBuyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GroupBuyService(
            new BasketModel(),
            new ApplyModel(),
            new SettingsModel()
        );
    }

    public function test_apply_fails_when_basket_not_in_progress(): void
    {
        $basket = ['code' => 'TEST001', 'progress' => '01', 'current_qty' => 0, 'target_qty' => 10];
        $result = $this->service->apply($basket, 99);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('신청 가능한 공구가 아닙니다', $result['message']);
    }

    public function test_cancel_fails_when_already_paid(): void
    {
        $apply = ['reg_no' => 1, 'basket_code' => 'TEST001', 'status' => '01', 'pay_status' => '02'];
        $result = $this->service->cancel($apply);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('결제 완료 건은 취소할 수 없습니다', $result['message']);
    }

    public function test_cancel_fails_when_already_cancelled(): void
    {
        $apply = ['reg_no' => 1, 'basket_code' => 'TEST001', 'status' => '02', 'pay_status' => '01'];
        $result = $this->service->cancel($apply);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('이미 취소된 신청입니다', $result['message']);
    }

    public function test_diy_price_validation_fails_when_over_max_rate(): void
    {
        $result = $this->service->validateDiyPrice(30000, 20000, 30);
        $this->assertFalse($result['valid']);
    }

    public function test_diy_price_validation_passes_within_max_rate(): void
    {
        $result = $this->service->validateDiyPrice(30000, 22000, 30);
        $this->assertTrue($result['valid']);
    }

    public function test_get_progress_label_returns_correct_label(): void
    {
        $this->assertSame('진행중', GroupBuyService::getProgressLabel('03'));
        $this->assertSame('결제성공', GroupBuyService::getProgressLabel('08'));
        $this->assertSame('알 수 없음', GroupBuyService::getProgressLabel('99'));
    }
}
