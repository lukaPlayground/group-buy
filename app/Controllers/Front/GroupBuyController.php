<?php

namespace App\Controllers\Front;

use App\Controllers\BaseController;
use App\Models\ApplyModel;
use App\Models\BasketModel;
use App\Models\SettingsModel;
use App\Services\GroupBuyService;
use App\Services\Mock\SmsMock;

class GroupBuyController extends BaseController
{
    private BasketModel $basketModel;
    private ApplyModel $applyModel;
    private GroupBuyService $service;

    public function __construct()
    {
        $this->basketModel = new BasketModel();
        $this->applyModel  = new ApplyModel();
        $this->service     = new GroupBuyService(
            $this->basketModel,
            $this->applyModel,
            new SettingsModel()
        );
    }

    public function index()
    {
        $type     = $this->request->getGet('type') ?? '';
        $progress = $this->request->getGet('progress') ?? '';
        $orderBy  = $this->request->getGet('order') ?? 'created_at';

        $baskets = $this->basketModel->getList($type, $progress, $orderBy);

        return view('front/groupbuy/list', [
            'baskets'  => $baskets,
            'type'     => $type,
            'progress' => $progress,
            'orderBy'  => $orderBy,
        ]);
    }

    public function detail(string $code)
    {
        $basket = $this->basketModel->getDetail($code);
        if (! $basket) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $myApply = null;
        if ($memNo = session()->get('user_id')) {
            $myApply = $this->applyModel->findActive($code, (int) $memNo);
        }

        $achievementRate = BasketModel::calcAchievementRate(
            (int) $basket['current_qty'],
            (int) $basket['target_qty']
        );

        return view('front/groupbuy/detail', [
            'basket'          => $basket,
            'myApply'         => $myApply,
            'achievementRate' => $achievementRate,
            'progressLabel'   => GroupBuyService::getProgressLabel($basket['progress']),
        ]);
    }

    public function apply(string $code)
    {
        $basket = $this->basketModel->find($code);
        if (! $basket) {
            return redirect()->back()->with('error', '공구를 찾을 수 없습니다.');
        }

        $result = $this->service->apply($basket, (int) session()->get('user_id'));

        if ($result['success']) {
            SmsMock::send(session()->get('email') ?? '', 'apply_ok', [
                'name'  => session()->get('name'),
                'goods' => $basket['code'],
            ]);
        }

        return redirect()->to("/groupbuy/{$code}")->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }

    public function cancel(string $code)
    {
        $memNo = (int) session()->get('user_id');
        $apply = $this->applyModel->findActive($code, $memNo);

        if (! $apply) {
            return redirect()->back()->with('error', '신청 내역을 찾을 수 없습니다.');
        }

        $result = $this->service->cancel($apply);

        return redirect()->to("/groupbuy/{$code}")->with(
            $result['success'] ? 'success' : 'error',
            $result['message']
        );
    }
}
