<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ApplyModel;
use App\Models\BasketModel;
use App\Models\GoodsModel;
use App\Models\SettingsModel;
use App\Services\GroupBuyService;
use App\Services\Mock\NicePayMock;
use App\Services\Mock\SmsMock;

class GroupBuyController extends BaseController
{
    private BasketModel $basketModel;
    private ApplyModel $applyModel;
    private GoodsModel $goodsModel;
    private SettingsModel $settingsModel;
    private GroupBuyService $service;

    public function __construct()
    {
        $this->basketModel   = new BasketModel();
        $this->applyModel    = new ApplyModel();
        $this->goodsModel    = new GoodsModel();
        $this->settingsModel = new SettingsModel();
        $this->service       = new GroupBuyService(
            $this->basketModel,
            $this->applyModel,
            $this->settingsModel
        );
    }

    public function index()
    {
        return view('admin/groupbuy/list', [
            'baskets' => $this->basketModel->getList(),
        ]);
    }

    public function create()
    {
        return view('admin/groupbuy/form', [
            'goods' => $this->goodsModel->findAll(),
        ]);
    }

    public function store()
    {
        $data = $this->request->getPost();

        if (strtotime($data['end_at']) <= time()) {
            return redirect()->back()->withInput()->with('error', '마감일은 현재 이후여야 합니다.');
        }

        if (! empty($data['diy_price'])) {
            $goods    = $this->goodsModel->find((int) $data['goods_no']);
            $settings = $this->settingsModel->getSettings();
            $check    = $this->service->validateDiyPrice(
                $goods['price'], (int) $data['diy_price'], $settings['cost_rate_max']
            );
            if (! $check['valid']) {
                return redirect()->back()->withInput()->with('error', $check['message']);
            }
        }

        $code = 'GB' . date('YmdHis');
        $this->basketModel->insert([
            'code'          => $code,
            'goods_no'      => (int) $data['goods_no'],
            'type'          => $data['type'],
            'target_qty'    => (int) $data['target_qty'],
            'diy_price'     => ! empty($data['diy_price']) ? (int) $data['diy_price'] : null,
            'benefit_type'  => $data['benefit_type'] ?? 'a',
            'benefit_value' => (int) ($data['benefit_value'] ?? 0),
            'benefit_unit'  => $data['benefit_unit'] ?? 'w',
            'end_at'        => $data['end_at'],
        ]);

        return redirect()->to('/admin/groupbuy')->with('success', '공구가 등록되었습니다.');
    }

    public function detail(string $code)
    {
        $basket = $this->basketModel->getDetail($code);
        if (! $basket) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('admin/groupbuy/detail', [
            'basket'        => $basket,
            'progressLabel' => GroupBuyService::getProgressLabel($basket['progress']),
        ]);
    }

    public function updateProgress(string $code)
    {
        $newProgress = $this->request->getPost('progress');
        $result      = $this->service->updateProgress($code, $newProgress);

        if ($result['success'] && $newProgress === GroupBuyService::STATUS_IN_PROGRESS) {
            $applies = $this->applyModel->getByBasket($code);
            $basket  = $this->basketModel->getDetail($code);
            foreach ($applies as $apply) {
                SmsMock::send($apply['email'], 'basket_start', ['goods' => $basket['goods_name']]);
            }
        }

        return redirect()->to("/admin/groupbuy/{$code}")->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }

    public function processPayment(string $code)
    {
        $basket = $this->basketModel->getDetail($code);
        if (! $basket || $basket['progress'] !== GroupBuyService::STATUS_PAYMENT_WAITING) {
            return redirect()->back()->with('error', '결제 처리 가능한 상태가 아닙니다.');
        }

        $applies = $this->applyModel->getByBasket($code);
        $price   = (int) ($basket['diy_price'] ?? $basket['goods_price']);

        foreach ($applies as $apply) {
            if ($apply['pay_status'] !== '01') continue;

            $result = NicePayMock::requestPayment($code, $price, $apply['card_no'] ?? '0000-0000-0000-0000');

            if ($result['status'] === 'success') {
                $this->applyModel->update($apply['reg_no'], [
                    'pay_status' => '02',
                    'order_no'   => $result['tid'],
                ]);
                SmsMock::send($apply['email'], 'payment_ok', [
                    'goods' => $basket['goods_name'],
                    'tid'   => $result['tid'],
                ]);
            } else {
                $this->applyModel->update($apply['reg_no'], ['pay_status' => '03']);
                SmsMock::send($apply['email'], 'payment_fail', ['goods' => $basket['goods_name']]);
            }
        }

        $this->basketModel->update($code, ['progress' => GroupBuyService::STATUS_PAYMENT_SUCCESS]);
        return redirect()->to("/admin/groupbuy/{$code}")->with('success', '결제 처리가 완료되었습니다.');
    }

    public function applies(string $code)
    {
        $basket  = $this->basketModel->getDetail($code);
        $applies = $this->applyModel->getByBasket($code);

        return view('admin/groupbuy/applies', [
            'basket'  => $basket,
            'applies' => $applies,
        ]);
    }

    public function settings()
    {
        return view('admin/settings', [
            'settings' => $this->settingsModel->getSettings(),
        ]);
    }

    public function saveSettings()
    {
        $costRateMax = (int) $this->request->getPost('cost_rate_max');
        if ($costRateMax < 1 || $costRateMax > 100) {
            return redirect()->back()->with('error', '할인율 상한은 1~100 사이여야 합니다.');
        }

        $settings = $this->settingsModel->getSettings();
        $this->settingsModel->update($settings['id'], ['cost_rate_max' => $costRateMax]);

        return redirect()->to('/admin/settings')->with('success', '설정이 저장되었습니다.');
    }
}
