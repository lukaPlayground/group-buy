<?php

namespace App\Services\Mock;

/**
 * NicePay 결제 흐름 시현용 Mock.
 * 실제 PG 연동 없음 — 데모 전용.
 */
class NicePayMock
{
    /**
     * 결제 요청 (항상 성공 반환)
     *
     * 실서비스에서는 NicePay API 호출:
     * POST https://pay.nicepay.co.kr/v1/payments
     * Authorization: Basic base64(clientId:secretKey)
     *
     * @return array{status: string, tid: string, amount: int}
     */
    public static function requestPayment(string $basketCode, int $amount, string $cardNo): array
    {
        $tid = 'mock_' . strtoupper($basketCode) . '_' . time();

        return [
            'status' => 'success',
            'tid'    => $tid,
            'amount' => $amount,
        ];
    }
}
