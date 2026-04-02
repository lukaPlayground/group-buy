# Group Buy Demo — Design Spec
**Date:** 2026-04-01
**Stack:** PHP · CodeIgniter 4 · MySQL
**Purpose:** 포트폴리오 데모 사이트 (로컬 실행)

---

## Overview

고도몰에 구축했던 공동구매(lffood) 모듈을 CodeIgniter 4 기반 독립 데모 앱으로 재구현.
포트폴리오 사이트(`lukaplayground.github.io`)의 GROUP BUY 항목에 연결할 상세 페이지와 함께 제공.

**결과물 2개:**
1. `group-buy/` — CI4 로컬 데모 앱
2. `lukaplayground.github.io/details/group-buy.html` — 포트폴리오 상세 페이지

---

## Architecture

```
Request
  └── Router
        ├── Front\GroupBuyController   ← 사용자 화면
        ├── Front\AuthController       ← 로그인/세션
        └── Admin\GroupBuyController   ← 관리자 화면 (AdminFilter 적용)
              ↓
          GroupBuyService              ← 핵심 비즈니스 로직
              ↓
      BasketModel / ApplyModel         ← DB 접근
              ↓
           MySQL
```

### Filters (CI4 Filters)
- `AuthFilter` — `/groupbuy/*/apply`, `/groupbuy/*/cancel` : 로그인 세션 확인, 없으면 `/login` 리디렉트
- `AdminFilter` — `/admin/*` 전체 : `session('role') === 'admin'` 확인, 아니면 403

---

## Naming Conventions

- DB 테이블: `gb_` 접두사 통일 (`gb_baskets`, `gb_applies`, `gb_goods`, `gb_settings`)
- 단, `users`는 접두사 없음 (범용 테이블)
- PHP 클래스: `BasketModel`, `ApplyModel` 등 `gb_` 제외 (네임스페이스로 구분)

---

## Progress Status Constants

```php
// GroupBuyService::STATUS_*
const STATUS_AWAITING_START   = '01'; // 시작대기
const STATUS_CANCELLED_BEFORE = '02'; // 시작전취소
const STATUS_IN_PROGRESS      = '03'; // 진행중
const STATUS_FORCE_CANCELLED  = '04'; // 강제취소
const STATUS_FORCE_COMPLETED  = '05'; // 강제완료
const STATUS_GOAL_FAILED      = '06'; // 미달성실패
const STATUS_PAYMENT_WAITING  = '07'; // 결제대기
const STATUS_PAYMENT_SUCCESS  = '08'; // 결제성공
const STATUS_PAYMENT_FAILED   = '09'; // 달성후실패
```

## Basket Type

| 값 | 의미 | 설명 |
|---|---|---|
| `s` | 싱글 | 단일 상품 공동구매 |
| `m` | 멀티 | 복수 상품 묶음 공동구매 |

프론트 목록에서 싱글/멀티 탭 필터로 구분 표시.

## Benefit Glossary

| 필드 | 값 | 의미 |
|---|---|---|
| `benefit_type` | `p` | 포인트 자동 지급 |
| `benefit_type` | `f` | 적립금 자동 지급 |
| `benefit_type` | `a` | 관리자 수기 지급 (데모에서 기본값) |
| `benefit_unit` | `po` | P (포인트 단위) |
| `benefit_unit` | `pe` | % (비율) |
| `benefit_unit` | `w` | 원 (금액) |

`diy_price` — 관리자가 직접 지정하는 공구 전용 판매가. null이면 `gb_goods.price` 사용.

---

## Database Schema

```sql
-- 회원
CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(100) UNIQUE NOT NULL,
  password   VARCHAR(255) NOT NULL,
  name       VARCHAR(50) NOT NULL,
  role       ENUM('user','admin') DEFAULT 'user',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 상품
CREATE TABLE gb_goods (
  no         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(200) NOT NULL,
  price      INT NOT NULL,
  image_url  VARCHAR(500),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 공구 바스켓
CREATE TABLE gb_baskets (
  code          VARCHAR(20) PRIMARY KEY,
  goods_no      INT NOT NULL,
  type          ENUM('s','m') DEFAULT 's',
  progress      CHAR(2) DEFAULT '01',
  target_qty    INT NOT NULL,
  current_qty   INT DEFAULT 0,
  diy_price     INT NULL,                  -- null이면 gb_goods.price 사용
  benefit_type  ENUM('p','f','a') DEFAULT 'a',
  benefit_value INT DEFAULT 0,
  benefit_unit  ENUM('po','pe','w') DEFAULT 'w',
  start_at      DATETIME,
  end_at        DATETIME NOT NULL,         -- 생성 시 NOW() 이후 필수 검증
  is_notification ENUM('y','n') DEFAULT 'n',
  created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (goods_no) REFERENCES gb_goods(no)
);

-- 신청 내역
-- UNIQUE(basket_code, mem_no): 동일 바스켓에 동일 회원 중복 신청 방지
CREATE TABLE gb_applies (
  reg_no      INT AUTO_INCREMENT PRIMARY KEY,
  basket_code VARCHAR(20) NOT NULL,
  mem_no      INT NOT NULL,
  status      CHAR(2) DEFAULT '01',   -- 01:신청완료 02:신청취소
  pay_status  CHAR(2) DEFAULT '01',   -- 01:미결제 02:결제완료 03:결제실패 04:결제취소
  order_no    VARCHAR(50),            -- NicePay TID (Transaction ID). 결제 완료 후 저장.
  -- NOTE: card_no는 데모용 평문 저장. 실서비스에서는 절대 저장 금지.
  card_no     VARCHAR(20),
  applied_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_basket_mem (basket_code, mem_no),
  FOREIGN KEY (basket_code) REFERENCES gb_baskets(code),
  FOREIGN KEY (mem_no) REFERENCES users(id)
);

-- 전역 설정 (관리자 화면에서 편집)
CREATE TABLE gb_settings (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  cost_rate_max  INT DEFAULT 30,       -- 공구가 최대 할인율(%)
  updated_at     DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## Directory Structure

```
group-buy/
├── app/
│   ├── Controllers/
│   │   ├── Front/
│   │   │   ├── GroupBuyController.php   ← 목록/상세/신청
│   │   │   └── AuthController.php       ← 로그인/로그아웃
│   │   └── Admin/
│   │       └── GroupBuyController.php   ← 관리자 CRUD + 상태변경
│   ├── Filters/
│   │   ├── AuthFilter.php               ← 로그인 세션 확인
│   │   └── AdminFilter.php              ← admin role 확인
│   ├── Models/
│   │   ├── BasketModel.php
│   │   ├── ApplyModel.php
│   │   ├── GoodsModel.php
│   │   └── UserModel.php
│   ├── Services/
│   │   ├── GroupBuyService.php          ← 핵심 비즈니스 로직 + STATUS_* 상수
│   │   └── Mock/
│   │       ├── NicePayMock.php
│   │       └── SmsMock.php
│   ├── Commands/
│   │   └── BasketStatusBatch.php        ← php spark basket:batch
│   └── Views/
│       ├── front/
│       │   ├── layout.php
│       │   ├── groupbuy/list.php
│       │   ├── groupbuy/detail.php
│       │   └── auth/login.php
│       └── admin/
│           ├── layout.php
│           ├── groupbuy/list.php
│           ├── groupbuy/form.php
│           ├── groupbuy/detail.php      ← 읽기 전용 + 상태 변경 버튼
│           ├── groupbuy/applies.php     ← 신청자 목록
│           └── settings.php
├── public/
│   └── assets/ (css, js)
├── db/
│   ├── schema.sql
│   └── seed.sql
├── writable/
│   └── logs/sms.log
└── README.md
```

---

## Pages & Features

### 사용자 화면

| Route | Controller Method | 기능 |
|---|---|---|
| GET `/groupbuy` | `Front\GroupBuyController::index` | 목록 (싱글/멀티 탭, 진행상태 필터, 정렬) |
| GET `/groupbuy/{code}` | `::detail` | 상세 (달성률, 남은기간, 신청자수) |
| POST `/groupbuy/{code}/apply` | `::apply` | 신청 [AuthFilter] |
| POST `/groupbuy/{code}/cancel` | `::cancel` | 신청 취소 [AuthFilter] |
| GET `/login` | `Front\AuthController::loginForm` | 로그인 폼 |
| POST `/login` | `::login` | 세션 생성 |
| GET `/logout` | `::logout` | 세션 파기 |

**신청 유효성 검사 (GroupBuyService::apply):**
- 바스켓 `progress !== '03'` → 에러: "신청 가능한 공구가 아닙니다"
- `gb_applies`에 동일 `(basket_code, mem_no)` + `status='01'` 존재 → 에러: "이미 신청한 공구입니다"

**취소 유효성 검사 (GroupBuyService::cancel):**
- `pay_status === '02'` (결제완료) → 에러: "결제 완료 건은 취소할 수 없습니다"
- `status === '02'` (이미 취소) → 에러: "이미 취소된 신청입니다"

### 관리자 화면 [AdminFilter 전체 적용]

| Route | Controller Method | 기능 |
|---|---|---|
| GET `/admin/groupbuy` | `Admin\GroupBuyController::index` | 공구 목록 + 상태 뱃지 |
| GET `/admin/groupbuy/create` | `::create` | 공구 등록 폼 |
| POST `/admin/groupbuy/create` | `::store` | 공구 저장 (end_at > NOW() 검증) |
| GET `/admin/groupbuy/{code}` | `::detail` | 상세 조회 (읽기 전용) + 상태 전환 버튼 |
| POST `/admin/groupbuy/{code}/progress` | `::updateProgress` | 상태 전환 (01→03, 03→04, 01→02) |
| POST `/admin/groupbuy/{code}/payment` | `::processPayment` | NicePayMock 결제 실행 (07→08 or 09) |
| GET `/admin/groupbuy/{code}/applies` | `::applies` | 신청자 목록 |
| GET `/admin/settings` | `::settings` | 전역 설정 조회/수정 (cost_rate_max 편집) |

---

## Business Logic

### Cron 배치 (BasketStatusBatch)

```
php spark basket:batch
↓
gb_baskets WHERE progress='03' AND end_at <= NOW() 조회
↓
foreach basket:
  if current_qty >= target_qty:
    basket.progress = '07' (결제대기)
    SmsMock::send(각 신청자, 'basket_complete', ...)   // 달성 안내
  else:
    basket.progress = '06' (미달성실패)
    gb_applies WHERE basket_code = ? → status = '02' (신청취소 처리)
    SmsMock::send(각 신청자, 'basket_fail', ...)        // 실패 안내
```

> `gb_applies` 레코드는 미달성 시에만 일괄 취소 처리. 결제대기(07)로 전환된 경우 신청 레코드는 그대로 유지.

### NicePay Mock (결제 흐름 시현)

```php
// 관리자가 결제대기(07) 바스켓의 "결제 처리" 버튼 클릭 시
// POST /admin/groupbuy/{code}/payment → Admin\GroupBuyController::processPayment
$result = NicePayMock::requestPayment($basketCode, $amount, $cardNo);

if ($result['status'] === 'success') {
    // gb_applies.pay_status = '02' (결제완료), order_no = TID 저장
    // basket.progress = '08' (결제성공)
    SmsMock::send($phone, 'payment_ok', [...]);
} else {
    // gb_applies.pay_status = '03' (결제실패)
    // basket.progress = '09' (달성후실패)
    SmsMock::send($phone, 'payment_fail', [...]);
    // 관리자 재시도 가능: 동일 엔드포인트 재호출
}
```

### SMS Mock — 상태별 템플릿 매핑

| 트리거 시점 | 템플릿 키 | 발송 대상 |
|---|---|---|
| 신청 완료 | `apply_ok` | 신청자 |
| 신청 취소 | `apply_cancel` | 신청자 |
| 공구 시작 (01→03) | `basket_start` | 전체 신청자 |
| 달성→결제대기 (→07) | `basket_complete` | 전체 신청자 |
| 미달성 실패 (→06) | `basket_fail` | 전체 신청자 |
| 결제 성공 (→08) | `payment_ok` | 신청자 |
| 결제 실패 (→09) | `payment_fail` | 신청자 |

```php
SmsMock::send($phone, $template, $params)
// 실제 발송 없이 writable/logs/sms.log 에 기록
```

### gb_settings 활용

`cost_rate_max` — 공구 등록 시 `diy_price` 할인율 상한 검증에 사용.
```
할인율(%) = (goods.price - diy_price) / goods.price * 100
if 할인율 > cost_rate_max → 에러: "최대 할인율을 초과했습니다"
```
관리자가 `/admin/settings`에서 이 상한값을 변경할 수 있다.

---

## Progress Status Flow

```
01 시작대기
  ├─(관리자: 시작) → 03 진행중        [SmsMock: basket_start]
  └─(관리자: 취소) → 02 시작전취소

03 진행중          ← 사용자 신청/취소 가능 구간
  ├─(Cron + 목표달성) → 07 결제대기   [SmsMock: basket_complete]
  ├─(Cron + 미달성)   → 06 미달성실패 [SmsMock: basket_fail]
  └─(관리자: 강제취소) → 04 강제취소

07 결제대기
  ├─(NicePayMock 성공) → 08 결제성공
  └─(NicePayMock 실패) → 09 달성후실패
```

---

## CSRF

CI4 기본 CSRF 보호 활성화 (`Config/Security.php`). 모든 POST 폼에 `<?= csrf_field() ?>` 포함.

---

## Portfolio Detail Page

`details/group-buy.html` — 기존 `detail.css` 스타일 완전 일치.

섹션 구성:
- **Overview** — 프로젝트 배경 및 목적
- **Core Logic** — 진행 상태 전환 로직 + `GroupBuyService` 코드 스니펫
- **How It Works** — 신청→결제→완료 플로우 (5단계 ordered list)
- **Mock Services** — NicePay/SMS/Cron 구조 설명
- **CTA** — "View on GitHub →" (레포 링크)
