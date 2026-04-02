<?php

namespace App\Services\Mock;

/**
 * SMS 발송 Mock.
 * 실제 발송 없이 writable/logs/sms.log 에 기록.
 * phone 파라미터는 데모용으로 email 주소를 식별자로 사용.
 */
class SmsMock
{
    private static array $templates = [
        'apply_ok'        => '[공동구매] {name}님, {goods} 공구 신청이 완료되었습니다.',
        'apply_cancel'    => '[공동구매] {name}님, {goods} 공구 신청이 취소되었습니다.',
        'basket_start'    => '[공동구매] {goods} 공구가 시작되었습니다! 지금 바로 신청하세요.',
        'basket_complete' => '[공동구매] {goods} 공구 목표 달성! 결제가 진행됩니다.',
        'basket_fail'     => '[공동구매] {goods} 공구가 목표 미달성으로 종료되었습니다.',
        'payment_ok'      => '[공동구매] {goods} 결제가 완료되었습니다. TID: {tid}',
        'payment_fail'    => '[공동구매] {goods} 결제에 실패했습니다. 관리자에게 문의하세요.',
    ];

    public static function send(string $phone, string $template, array $params = []): void
    {
        $message = self::$templates[$template] ?? $template;
        foreach ($params as $key => $value) {
            $message = str_replace("{{$key}}", $value, $message);
        }

        $logLine = sprintf(
            "[%s] TO:%s TMPL:%s MSG:%s\n",
            date('Y-m-d H:i:s'),
            $phone,
            $template,
            $message
        );

        file_put_contents(WRITEPATH . 'logs/sms.log', $logLine, FILE_APPEND);
    }
}
