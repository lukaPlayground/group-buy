# Group Buy Demo Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** CodeIgniter 4 기반 공동구매 데모 앱을 구축하고 포트폴리오 상세 페이지까지 완성한다.

**Architecture:** CI4 MVC 구조로 Front/Admin 두 컨텍스트를 분리. GroupBuyService가 핵심 비즈니스 로직(상태 전환, 신청/취소 유효성)을 담당하고, Controller는 HTTP 레이어만 처리. Mock 서비스(NicePay, SMS)는 실제 연동 없이 구조만 시현.

**Tech Stack:** PHP 8.1+, CodeIgniter 4.x, MySQL 8.0, PHPUnit (CI4 내장)

---

## File Map

| 파일 | 역할 |
|---|---|
| `app/Config/Routes.php` | 전체 라우팅 정의 |
| `app/Config/Filters.php` | AuthFilter / AdminFilter 등록 |
| `app/Filters/AuthFilter.php` | 로그인 세션 확인 |
| `app/Filters/AdminFilter.php` | admin role 확인 |
| `app/Models/UserModel.php` | users 테이블 |
| `app/Models/BasketModel.php` | gb_baskets 테이블 |
| `app/Models/ApplyModel.php` | gb_applies 테이블 |
| `app/Models/GoodsModel.php` | gb_goods 테이블 |
| `app/Models/SettingsModel.php` | gb_settings 테이블 |
| `app/Services/GroupBuyService.php` | 핵심 비즈니스 로직 + STATUS_* 상수 |
| `app/Services/Mock/NicePayMock.php` | 결제 흐름 시현 |
| `app/Services/Mock/SmsMock.php` | SMS 발송 로그 기록 |
| `app/Commands/BasketStatusBatch.php` | `php spark basket:batch` |
| `app/Controllers/Front/AuthController.php` | 로그인/로그아웃 |
| `app/Controllers/Front/GroupBuyController.php` | 목록/상세/신청/취소 |
| `app/Controllers/Admin/GroupBuyController.php` | 관리자 CRUD + 상태변경 + 결제처리 |
| `app/Views/front/layout.php` | 프론트 공통 레이아웃 |
| `app/Views/front/auth/login.php` | 로그인 폼 |
| `app/Views/front/groupbuy/list.php` | 공구 목록 |
| `app/Views/front/groupbuy/detail.php` | 공구 상세 |
| `app/Views/admin/layout.php` | 관리자 공통 레이아웃 |
| `app/Views/admin/groupbuy/list.php` | 관리자 공구 목록 |
| `app/Views/admin/groupbuy/form.php` | 공구 등록 폼 |
| `app/Views/admin/groupbuy/detail.php` | 공구 상세 + 상태 버튼 |
| `app/Views/admin/groupbuy/applies.php` | 신청자 목록 |
| `app/Views/admin/settings.php` | 전역 설정 |
| `db/schema.sql` | 테이블 DDL |
| `db/seed.sql` | 샘플 데이터 |
| `public/assets/css/front.css` | 프론트 스타일 |
| `public/assets/css/admin.css` | 관리자 스타일 |
| `tests/Services/GroupBuyServiceTest.php` | 서비스 단위 테스트 |

---

## Task 1: CI4 프로젝트 설치 및 기본 설정

**Files:**
- Create: `.env`
- Modify: `app/Config/App.php`
- Modify: `app/Config/Database.php`

- [ ] **Step 1: Composer로 CI4 설치**

```bash
cd /Volumes/Windows/ai-code/group-buy
composer create-project codeigniter4/appstarter . --no-interaction
```

Expected: `vendor/`, `app/`, `public/`, `spark` 생성됨

- [ ] **Step 2: .env 파일 생성**

```bash
cp env .env
```

`.env` 파일을 열어 아래 항목 수정:
```
CI_ENVIRONMENT = development

database.default.hostname = localhost
database.default.database = group_buy_demo
database.default.username = root
database.default.password = (본인 MySQL 비밀번호)
database.default.DBDriver = MySQLi
database.default.port = 3306
```

- [ ] **Step 3: MySQL에 데이터베이스 생성**

```bash
mysql -u root -p -e "CREATE DATABASE group_buy_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

- [ ] **Step 4: baseURL 설정**

`app/Config/App.php` 수정:
```php
public string $baseURL = 'http://localhost:8080/';
```

- [ ] **Step 5: 서버 실행 확인**

```bash
php spark serve
```

브라우저에서 `http://localhost:8080` 접속 → CI4 Welcome 페이지 확인

- [ ] **Step 6: Git 초기화 및 첫 커밋**

```bash
git init
git remote add origin https://github.com/lukaPlayground/group-buy.git
git add .
git commit -m "chore: initial CI4 project setup"
git push -u origin main
```

---

## Task 2: DB 스키마 및 Seed 데이터

**Files:**
- Create: `db/schema.sql`
- Create: `db/seed.sql`

- [ ] **Step 1: schema.sql 작성**

`db/schema.sql`:
```sql
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS gb_applies;
DROP TABLE IF EXISTS gb_baskets;
DROP TABLE IF EXISTS gb_goods;
DROP TABLE IF EXISTS gb_settings;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  email      VARCHAR(100) UNIQUE NOT NULL,
  password   VARCHAR(255) NOT NULL,
  name       VARCHAR(50) NOT NULL,
  role       ENUM('user','admin') DEFAULT 'user',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE gb_goods (
  no         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(200) NOT NULL,
  price      INT NOT NULL,
  image_url  VARCHAR(500),
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE gb_baskets (
  code            VARCHAR(20) PRIMARY KEY,
  goods_no        INT NOT NULL,
  type            ENUM('s','m') DEFAULT 's',
  progress        CHAR(2) DEFAULT '01',
  target_qty      INT NOT NULL,
  current_qty     INT DEFAULT 0,
  diy_price       INT NULL,
  benefit_type    ENUM('p','f','a') DEFAULT 'a',
  benefit_value   INT DEFAULT 0,
  benefit_unit    ENUM('po','pe','w') DEFAULT 'w',
  start_at        DATETIME,
  end_at          DATETIME NOT NULL,
  is_notification ENUM('y','n') DEFAULT 'n',
  created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (goods_no) REFERENCES gb_goods(no)
);

CREATE TABLE gb_applies (
  reg_no      INT AUTO_INCREMENT PRIMARY KEY,
  basket_code VARCHAR(20) NOT NULL,
  mem_no      INT NOT NULL,
  status      CHAR(2) DEFAULT '01',
  pay_status  CHAR(2) DEFAULT '01',
  order_no    VARCHAR(50),
  card_no     VARCHAR(20),
  applied_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_basket_mem (basket_code, mem_no),
  FOREIGN KEY (basket_code) REFERENCES gb_baskets(code),
  FOREIGN KEY (mem_no) REFERENCES users(id)
);

CREATE TABLE gb_settings (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  cost_rate_max INT DEFAULT 30,
  updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

- [ ] **Step 2: seed.sql 작성**

`db/seed.sql`:
```sql
-- 계정 비밀번호: password (bcrypt)
INSERT INTO users (email, password, name, role) VALUES
('admin@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'admin'),
('user1@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '홍길동', 'user'),
('user2@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '김철수', 'user');

INSERT INTO gb_goods (name, price, image_url) VALUES
('제주 감귤 5kg', 28000, NULL),
('경북 사과 10kg', 45000, NULL),
('완도 전복 1kg', 62000, NULL),
('남해 멸치 500g', 18000, NULL),
('보성 녹차 세트', 35000, NULL);

INSERT INTO gb_settings (cost_rate_max) VALUES (30);

-- 진행중(03) 싱글 바스켓
INSERT INTO gb_baskets (code, goods_no, type, progress, target_qty, current_qty, diy_price, end_at) VALUES
('GB20240101001', 1, 's', '03', 50, 32, 24000, DATE_ADD(NOW(), INTERVAL 7 DAY)),
('GB20240101002', 2, 's', '03', 30, 30, 40000, DATE_ADD(NOW(), INTERVAL 3 DAY)),
('GB20240101003', 3, 'm', '03', 20, 8, 55000, DATE_ADD(NOW(), INTERVAL 14 DAY));

-- 시작대기(01)
INSERT INTO gb_baskets (code, goods_no, type, progress, target_qty, current_qty, diy_price, end_at) VALUES
('GB20240101004', 4, 's', '01', 100, 0, 15000, DATE_ADD(NOW(), INTERVAL 30 DAY));

-- 결제성공(08)
INSERT INTO gb_baskets (code, goods_no, type, progress, target_qty, current_qty, diy_price, end_at) VALUES
('GB20240101005', 5, 's', '08', 40, 40, 30000, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- 신청 내역 (user1이 GB20240101001 신청)
INSERT INTO gb_applies (basket_code, mem_no, status, pay_status) VALUES
('GB20240101001', 2, '01', '01'),
('GB20240101002', 2, '01', '02'),
('GB20240101003', 3, '01', '01');
```

- [ ] **Step 3: DB에 적용**

```bash
mysql -u root -p group_buy_demo < db/schema.sql
mysql -u root -p group_buy_demo < db/seed.sql
```

- [ ] **Step 4: 커밋**

```bash
git add db/
git commit -m "feat: add DB schema and seed data"
```

---

## Task 3: Filters (인증/권한)

**Files:**
- Create: `app/Filters/AuthFilter.php`
- Create: `app/Filters/AdminFilter.php`
- Modify: `app/Config/Filters.php`

- [ ] **Step 1: AuthFilter 작성**

`app/Filters/AuthFilter.php`:
```php
<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('user_id')) {
            return redirect()->to('/login')->with('error', '로그인이 필요합니다.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
```

- [ ] **Step 2: AdminFilter 작성**

`app/Filters/AdminFilter.php`:
```php
<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('role') !== 'admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
```

- [ ] **Step 3: Filters.php 등록**

`app/Config/Filters.php`의 `$aliases` 배열에 추가:
```php
public array $aliases = [
    'csrf'      => \CodeIgniter\Filters\CSRF::class,
    'toolbar'   => \CodeIgniter\Filters\DebugToolbar::class,
    'honeypot'  => \CodeIgniter\Filters\Honeypot::class,
    'invalidchars' => \CodeIgniter\Filters\InvalidChars::class,
    'secureheaders' => \CodeIgniter\Filters\SecureHeaders::class,
    'auth'      => \App\Filters\AuthFilter::class,
    'admin'     => \App\Filters\AdminFilter::class,
];
```

- [ ] **Step 4: 커밋**

```bash
git add app/Filters/ app/Config/Filters.php
git commit -m "feat: add AuthFilter and AdminFilter"
```

---

## Task 4: Models

**Files:**
- Create: `app/Models/UserModel.php`
- Create: `app/Models/GoodsModel.php`
- Create: `app/Models/BasketModel.php`
- Create: `app/Models/ApplyModel.php`
- Create: `app/Models/SettingsModel.php`

- [ ] **Step 1: UserModel 작성**

`app/Models/UserModel.php`:
```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table      = 'users';
    protected $primaryKey = 'id';
    protected $allowedFields = ['email', 'password', 'name', 'role'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = '';

    public function findByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }
}
```

- [ ] **Step 2: GoodsModel 작성**

`app/Models/GoodsModel.php`:
```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class GoodsModel extends Model
{
    protected $table      = 'gb_goods';
    protected $primaryKey = 'no';
    protected $allowedFields = ['name', 'price', 'image_url'];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = '';
}
```

- [ ] **Step 3: BasketModel 작성**

`app/Models/BasketModel.php`:
```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class BasketModel extends Model
{
    protected $table      = 'gb_baskets';
    protected $primaryKey = 'code';
    protected $allowedFields = [
        'code', 'goods_no', 'type', 'progress',
        'target_qty', 'current_qty', 'diy_price',
        'benefit_type', 'benefit_value', 'benefit_unit',
        'start_at', 'end_at', 'is_notification',
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = '';

    /**
     * 목록 조회 (JOIN gb_goods)
     */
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

    /**
     * 상세 조회 (JOIN gb_goods)
     */
    public function getDetail(string $code): ?array
    {
        return $this->db->table('gb_baskets b')
            ->select('b.*, g.name AS goods_name, g.price AS goods_price, g.image_url')
            ->join('gb_goods g', 'g.no = b.goods_no')
            ->where('b.code', $code)
            ->get()->getRowArray();
    }

    /**
     * 달성률(%) 계산
     */
    public static function calcAchievementRate(int $current, int $target): int
    {
        if ($target <= 0) return 0;
        return (int) min(100, round($current / $target * 100));
    }
}
```

- [ ] **Step 4: ApplyModel 작성**

`app/Models/ApplyModel.php`:
```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class ApplyModel extends Model
{
    protected $table      = 'gb_applies';
    protected $primaryKey = 'reg_no';
    protected $allowedFields = [
        'basket_code', 'mem_no', 'status', 'pay_status', 'order_no', 'card_no',
    ];
    protected $useTimestamps = true;
    protected $createdField = 'applied_at';
    protected $updatedField = '';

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
```

- [ ] **Step 5: SettingsModel 작성**

`app/Models/SettingsModel.php`:
```php
<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingsModel extends Model
{
    protected $table      = 'gb_settings';
    protected $primaryKey = 'id';
    protected $allowedFields = ['cost_rate_max'];
    protected $useTimestamps = true;
    protected $createdField  = '';
    protected $updatedField  = 'updated_at';

    public function getSettings(): array
    {
        return $this->first() ?? ['id' => 1, 'cost_rate_max' => 30];
    }
}
```

- [ ] **Step 6: 커밋**

```bash
git add app/Models/
git commit -m "feat: add all models (User, Goods, Basket, Apply, Settings)"
```

---

## Task 5: GroupBuyService (핵심 비즈니스 로직)

**Files:**
- Create: `app/Services/GroupBuyService.php`
- Create: `tests/Services/GroupBuyServiceTest.php`

- [ ] **Step 1: 테스트 파일 작성 (TDD)**

`tests/Services/GroupBuyServiceTest.php`:
```php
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

    // --- apply() ---

    public function test_apply_fails_when_basket_not_in_progress(): void
    {
        $basket = ['code' => 'TEST001', 'progress' => '01', 'current_qty' => 0, 'target_qty' => 10];
        $result = $this->service->apply($basket, 99);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('신청 가능한 공구가 아닙니다', $result['message']);
    }

    // --- cancel() ---

    public function test_cancel_fails_when_already_paid(): void
    {
        $apply = ['reg_no' => 1, 'status' => '01', 'pay_status' => '02'];
        $result = $this->service->cancel($apply);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('결제 완료 건은 취소할 수 없습니다', $result['message']);
    }

    public function test_cancel_fails_when_already_cancelled(): void
    {
        $apply = ['reg_no' => 1, 'status' => '02', 'pay_status' => '01'];
        $result = $this->service->cancel($apply);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('이미 취소된 신청입니다', $result['message']);
    }

    // --- validateDiyPrice() ---

    public function test_diy_price_validation_fails_when_over_max_rate(): void
    {
        $result = $this->service->validateDiyPrice(30000, 20000, 30);
        // 할인율 = (30000-20000)/30000*100 = 33.3% > 30% → 실패
        $this->assertFalse($result['valid']);
    }

    public function test_diy_price_validation_passes_within_max_rate(): void
    {
        $result = $this->service->validateDiyPrice(30000, 22000, 30);
        // 할인율 = (30000-22000)/30000*100 = 26.7% <= 30% → 통과
        $this->assertTrue($result['valid']);
    }

    // --- getProgressLabel() ---

    public function test_get_progress_label_returns_correct_label(): void
    {
        $this->assertSame('진행중', GroupBuyService::getProgressLabel('03'));
        $this->assertSame('결제성공', GroupBuyService::getProgressLabel('08'));
        $this->assertSame('알 수 없음', GroupBuyService::getProgressLabel('99'));
    }
}
```

- [ ] **Step 2: 테스트 실행 → 실패 확인**

```bash
php spark test tests/Services/GroupBuyServiceTest
```

Expected: FAIL — "Class GroupBuyService not found"

- [ ] **Step 3: GroupBuyService 구현**

`app/Services/GroupBuyService.php`:
```php
<?php

namespace App\Services;

use App\Models\ApplyModel;
use App\Models\BasketModel;
use App\Models\SettingsModel;

class GroupBuyService
{
    // 진행 상태 상수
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

    /**
     * 공구 신청
     */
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

    /**
     * 신청 취소
     */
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

    /**
     * diy_price 할인율 검증
     */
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

    /**
     * 진행 상태 레이블
     */
    public static function getProgressLabel(string $code): string
    {
        return self::$progressLabels[$code] ?? '알 수 없음';
    }

    /**
     * 관리자 상태 전환 (허용된 전환만)
     */
    public function updateProgress(string $code, string $newProgress): array
    {
        $basket = $this->basketModel->find($code);
        if (! $basket) {
            return ['success' => false, 'message' => '공구를 찾을 수 없습니다.'];
        }

        $current = $basket['progress'];
        $allowed = [
            self::STATUS_AWAITING_START   => [self::STATUS_IN_PROGRESS, self::STATUS_CANCELLED_BEFORE],
            self::STATUS_IN_PROGRESS      => [self::STATUS_FORCE_CANCELLED, self::STATUS_FORCE_COMPLETED],
        ];

        if (! isset($allowed[$current]) || ! in_array($newProgress, $allowed[$current], true)) {
            return ['success' => false, 'message' => '허용되지 않는 상태 전환입니다.'];
        }

        $this->basketModel->update($code, ['progress' => $newProgress]);
        return ['success' => true, 'message' => '상태가 변경되었습니다.'];
    }
}
```

- [ ] **Step 4: 테스트 재실행 → 통과 확인**

```bash
php spark test tests/Services/GroupBuyServiceTest
```

Expected: 모든 테스트 PASS

- [ ] **Step 5: 커밋**

```bash
git add app/Services/GroupBuyService.php tests/Services/GroupBuyServiceTest.php
git commit -m "feat: add GroupBuyService with unit tests"
```

---

## Task 6: Mock Services

**Files:**
- Create: `app/Services/Mock/NicePayMock.php`
- Create: `app/Services/Mock/SmsMock.php`

- [ ] **Step 1: NicePayMock 작성**

`app/Services/Mock/NicePayMock.php`:
```php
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
     * @return array{status: string, tid: string, amount: int}
     */
    public static function requestPayment(string $basketCode, int $amount, string $cardNo): array
    {
        // 실서비스에서는 NicePay API 호출:
        // POST https://pay.nicepay.co.kr/v1/payments
        // Authorization: Basic base64(clientId:secretKey)
        // body: { "goodsName": ..., "amount": ..., "cardNo": ... }

        $tid = 'mock_' . strtoupper($basketCode) . '_' . time();

        return [
            'status' => 'success',  // 'success' | 'fail'
            'tid'    => $tid,
            'amount' => $amount,
        ];
    }
}
```

- [ ] **Step 2: SmsMock 작성**

`app/Services/Mock/SmsMock.php`:
```php
<?php

namespace App\Services\Mock;

/**
 * SMS 발송 Mock. 실제 발송 없이 로그 파일에 기록.
 * 로그: WRITEPATH . 'logs/sms.log'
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
```

- [ ] **Step 3: 커밋**

```bash
git add app/Services/Mock/
git commit -m "feat: add NicePayMock and SmsMock"
```

---

## Task 7: Cron 배치 커맨드

**Files:**
- Create: `app/Commands/BasketStatusBatch.php`

- [ ] **Step 1: BasketStatusBatch 작성**

`app/Commands/BasketStatusBatch.php`:
```php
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

        // 진행중(03)이고 end_at이 현재 이전인 바스켓 조회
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
                // 목표 달성 → 결제대기(07)
                $basketModel->update($basket['code'], ['progress' => GroupBuyService::STATUS_PAYMENT_WAITING]);
                foreach ($applies as $apply) {
                    SmsMock::send($apply['email'], 'basket_complete', ['goods' => $basket['goods_name']]);
                }
                CLI::write("[달성] {$basket['code']} → 결제대기(07)", 'green');
            } else {
                // 목표 미달성 → 미달성실패(06), 신청 일괄 취소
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
```

- [ ] **Step 2: 커맨드 등록 확인**

```bash
php spark list
```

Expected: `basket:batch` 커맨드가 `GroupBuy` 그룹에 표시됨

- [ ] **Step 3: 커밋**

```bash
git add app/Commands/
git commit -m "feat: add BasketStatusBatch spark command"
```

---

## Task 8: 라우팅 설정

**Files:**
- Modify: `app/Config/Routes.php`

- [ ] **Step 1: Routes.php 전체 교체**

`app/Config/Routes.php`의 라우트 정의 부분에 아래 추가 (기존 default route 유지):
```php
// ===== Front =====
$routes->get('/',          'Front\GroupBuyController::index');
$routes->get('groupbuy',   'Front\GroupBuyController::index');
$routes->get('groupbuy/(:segment)', 'Front\GroupBuyController::detail/$1');
$routes->post('groupbuy/(:segment)/apply',  'Front\GroupBuyController::apply/$1',  ['filter' => 'auth']);
$routes->post('groupbuy/(:segment)/cancel', 'Front\GroupBuyController::cancel/$1', ['filter' => 'auth']);

$routes->get('login',  'Front\AuthController::loginForm');
$routes->post('login', 'Front\AuthController::login');
$routes->get('logout', 'Front\AuthController::logout');

// ===== Admin =====
$routes->group('admin', ['filter' => 'admin'], function($routes) {
    $routes->get('groupbuy',                          'Admin\GroupBuyController::index');
    $routes->get('groupbuy/create',                   'Admin\GroupBuyController::create');
    $routes->post('groupbuy/create',                  'Admin\GroupBuyController::store');
    $routes->get('groupbuy/(:segment)',               'Admin\GroupBuyController::detail/$1');
    $routes->post('groupbuy/(:segment)/progress',     'Admin\GroupBuyController::updateProgress/$1');
    $routes->post('groupbuy/(:segment)/payment',      'Admin\GroupBuyController::processPayment/$1');
    $routes->get('groupbuy/(:segment)/applies',       'Admin\GroupBuyController::applies/$1');
    $routes->get('settings',                          'Admin\GroupBuyController::settings');
    $routes->post('settings',                         'Admin\GroupBuyController::saveSettings');
});
```

- [ ] **Step 2: 커밋**

```bash
git add app/Config/Routes.php
git commit -m "feat: configure all routes (front + admin)"
```

---

## Task 9: 프론트 컨트롤러 및 뷰

**Files:**
- Create: `app/Controllers/Front/AuthController.php`
- Create: `app/Controllers/Front/GroupBuyController.php`
- Create: `app/Views/front/layout.php`
- Create: `app/Views/front/auth/login.php`
- Create: `app/Views/front/groupbuy/list.php`
- Create: `app/Views/front/groupbuy/detail.php`
- Create: `public/assets/css/front.css`

- [ ] **Step 1: AuthController 작성**

`app/Controllers/Front/AuthController.php`:
```php
<?php

namespace App\Controllers\Front;

use App\Controllers\BaseController;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (session()->get('user_id')) {
            return redirect()->to('/groupbuy');
        }
        return view('front/auth/login', ['error' => session()->getFlashdata('error')]);
    }

    public function login()
    {
        $email    = $this->request->getPost('email');
        $password = $this->request->getPost('password');

        $user = (new UserModel())->findByEmail($email);

        if (! $user || ! password_verify($password, $user['password'])) {
            return redirect()->back()->with('error', '이메일 또는 비밀번호가 올바르지 않습니다.');
        }

        session()->set([
            'user_id' => $user['id'],
            'name'    => $user['name'],
            'role'    => $user['role'],
            'email'   => $user['email'],
        ]);

        return redirect()->to('/groupbuy');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}
```

- [ ] **Step 2: Front GroupBuyController 작성**

`app/Controllers/Front/GroupBuyController.php`:
```php
<?php

namespace App\Controllers\Front;

use App\Controllers\BaseController;
use App\Models\ApplyModel;
use App\Models\BasketModel;
use App\Services\GroupBuyService;
use App\Services\Mock\SmsMock;
use App\Models\SettingsModel;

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
            $myApply = $this->applyModel->findActive($code, $memNo);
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

        $result = $this->service->apply($basket, session()->get('user_id'));

        if ($result['success']) {
            // SmsMock은 데모용이므로 phone 대신 email을 식별자로 사용 (로그에 기록)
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
        $memNo = session()->get('user_id');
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
```

- [ ] **Step 3: 프론트 레이아웃 뷰 작성**

`app/Views/front/layout.php`:
```php
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? '공동구매') ?> — Group Buy Demo</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/front.css') ?>">
</head>
<body>
<header class="site-header">
  <a href="<?= base_url('groupbuy') ?>" class="logo">공동구매 데모</a>
  <nav>
    <?php if (session()->get('user_id')): ?>
      <span><?= esc(session()->get('name')) ?>님</span>
      <a href="<?= base_url('logout') ?>">로그아웃</a>
    <?php else: ?>
      <a href="<?= base_url('login') ?>">로그인</a>
    <?php endif; ?>
    <?php if (session()->get('role') === 'admin'): ?>
      <a href="<?= base_url('admin/groupbuy') ?>">관리자</a>
    <?php endif; ?>
  </nav>
</header>

<main class="container">
  <?php if ($msg = session()->getFlashdata('success')): ?>
    <div class="alert alert--success"><?= esc($msg) ?></div>
  <?php endif; ?>
  <?php if ($msg = session()->getFlashdata('error')): ?>
    <div class="alert alert--error"><?= esc($msg) ?></div>
  <?php endif; ?>

  <?= $this->renderSection('content') ?>
</main>
</body>
</html>
```

- [ ] **Step 4: 로그인 뷰 작성**

`app/Views/front/auth/login.php`:
```php
<?= $this->extend('front/layout') ?>
<?= $this->section('content') ?>

<div class="login-wrap">
  <h1>로그인</h1>
  <?php if (!empty($error)): ?>
    <p class="alert alert--error"><?= esc($error) ?></p>
  <?php endif; ?>
  <form method="post" action="<?= base_url('login') ?>">
    <?= csrf_field() ?>
    <label>이메일<input type="email" name="email" required></label>
    <label>비밀번호<input type="password" name="password" required></label>
    <button type="submit">로그인</button>
  </form>
  <p class="hint">데모 계정: admin@demo.com 또는 user1@demo.com · 비밀번호: password</p>
</div>

<?= $this->endSection() ?>
```

- [ ] **Step 5: 공구 목록 뷰 작성**

`app/Views/front/groupbuy/list.php`:
```php
<?= $this->extend('front/layout') ?>
<?= $this->section('content') ?>

<div class="page-header">
  <h1>공동구매 목록</h1>
</div>

<div class="filter-bar">
  <a href="?<?= http_build_query(array_merge($_GET, ['type' => ''])) ?>" class="<?= $type === '' ? 'active' : '' ?>">전체</a>
  <a href="?<?= http_build_query(array_merge($_GET, ['type' => 's'])) ?>" class="<?= $type === 's' ? 'active' : '' ?>">싱글</a>
  <a href="?<?= http_build_query(array_merge($_GET, ['type' => 'm'])) ?>" class="<?= $type === 'm' ? 'active' : '' ?>">멀티</a>
  &nbsp;|&nbsp;
  <a href="?<?= http_build_query(array_merge($_GET, ['progress' => '03'])) ?>" class="<?= $progress === '03' ? 'active' : '' ?>">진행중</a>
  <a href="?<?= http_build_query(array_merge($_GET, ['progress' => ''])) ?>" class="<?= $progress === '' ? 'active' : '' ?>">전체상태</a>
</div>

<div class="basket-grid">
  <?php foreach ($baskets as $b): ?>
    <?php
      $rate  = \App\Models\BasketModel::calcAchievementRate((int)$b['current_qty'], (int)$b['target_qty']);
      $label = \App\Services\GroupBuyService::getProgressLabel($b['progress']);
      $price = $b['diy_price'] ?? $b['goods_price'];
    ?>
    <a class="basket-card" href="<?= base_url('groupbuy/' . $b['code']) ?>">
      <span class="badge badge--<?= $b['progress'] ?>"><?= esc($label) ?></span>
      <h2><?= esc($b['goods_name']) ?></h2>
      <p class="price"><?= number_format($price) ?>원</p>
      <div class="progress-bar">
        <div class="progress-bar__fill" style="width:<?= $rate ?>%"></div>
      </div>
      <p class="stats"><?= $b['current_qty'] ?>명 신청 / 목표 <?= $b['target_qty'] ?>명 (<?= $rate ?>%)</p>
      <p class="deadline">마감: <?= date('Y-m-d', strtotime($b['end_at'])) ?></p>
    </a>
  <?php endforeach; ?>
</div>

<?= $this->endSection() ?>
```

- [ ] **Step 6: 공구 상세 뷰 작성**

`app/Views/front/groupbuy/detail.php`:
```php
<?= $this->extend('front/layout') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('groupbuy') ?>" class="back-link">← 목록</a>

<div class="detail-wrap">
  <span class="badge badge--<?= $basket['progress'] ?>"><?= esc($progressLabel) ?></span>
  <h1><?= esc($basket['goods_name']) ?></h1>

  <div class="price-box">
    <span class="price-original"><?= number_format($basket['goods_price']) ?>원</span>
    <span class="price-diy"><?= number_format($basket['diy_price'] ?? $basket['goods_price']) ?>원</span>
  </div>

  <div class="progress-bar">
    <div class="progress-bar__fill" style="width:<?= $achievementRate ?>%"></div>
  </div>
  <p><?= $basket['current_qty'] ?>명 신청 · 목표 <?= $basket['target_qty'] ?>명 · 달성률 <?= $achievementRate ?>%</p>
  <p>마감: <?= $basket['end_at'] ?></p>

  <?php if ($basket['progress'] === '03'): ?>
    <?php if ($myApply): ?>
      <form method="post" action="<?= base_url("groupbuy/{$basket['code']}/cancel") ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--cancel">신청 취소</button>
      </form>
    <?php elseif (session()->get('user_id')): ?>
      <form method="post" action="<?= base_url("groupbuy/{$basket['code']}/apply") ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn--apply">신청하기</button>
      </form>
    <?php else: ?>
      <a href="<?= base_url('login') ?>" class="btn btn--apply">로그인 후 신청</a>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?= $this->endSection() ?>
```

- [ ] **Step 7: front.css 작성**

`public/assets/css/front.css`:
```css
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Pretendard', 'Apple SD Gothic Neo', sans-serif; background: #f5f5f7; color: #1d1d1f; }
a { color: inherit; text-decoration: none; }

.site-header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 2rem; background: #fff; border-bottom: 1px solid #e0e0e0; }
.logo { font-weight: 700; font-size: 1.1rem; }
.site-header nav { display: flex; gap: 1rem; font-size: 0.9rem; }

.container { max-width: 1100px; margin: 0 auto; padding: 2rem 1rem; }
.page-header { margin-bottom: 1.5rem; }
.page-header h1 { font-size: 1.8rem; font-weight: 700; }

.alert { padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.9rem; }
.alert--success { background: #d1fae5; color: #065f46; }
.alert--error   { background: #fee2e2; color: #991b1b; }

.filter-bar { display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap; font-size: 0.85rem; }
.filter-bar a { padding: 0.3rem 0.75rem; border-radius: 999px; background: #e5e7eb; color: #374151; }
.filter-bar a.active { background: #1d1d1f; color: #fff; }

.basket-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.25rem; }
.basket-card { background: #fff; border-radius: 12px; padding: 1.25rem; border: 1px solid #e5e7eb; display: block; transition: box-shadow .2s; }
.basket-card:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
.basket-card h2 { font-size: 1rem; font-weight: 600; margin: 0.5rem 0; }
.price { font-size: 1.2rem; font-weight: 700; color: #1d1d1f; margin-bottom: 0.75rem; }
.stats { font-size: 0.8rem; color: #6b7280; margin-top: 0.4rem; }
.deadline { font-size: 0.8rem; color: #9ca3af; margin-top: 0.25rem; }

.badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
.badge--03 { background: #dcfce7; color: #166534; }
.badge--01 { background: #fef9c3; color: #854d0e; }
.badge--07 { background: #dbeafe; color: #1e40af; }
.badge--08 { background: #e0e7ff; color: #3730a3; }
.badge--06, .badge--04, .badge--02, .badge--09 { background: #f3f4f6; color: #6b7280; }

.progress-bar { height: 6px; background: #e5e7eb; border-radius: 999px; overflow: hidden; margin: 0.5rem 0; }
.progress-bar__fill { height: 100%; background: #16a34a; border-radius: 999px; transition: width .3s; }

.detail-wrap { background: #fff; border-radius: 16px; padding: 2rem; max-width: 600px; }
.back-link { display: inline-block; margin-bottom: 1rem; font-size: 0.9rem; color: #6b7280; }
.price-box { display: flex; gap: 1rem; align-items: baseline; margin: 1rem 0; }
.price-original { font-size: 0.95rem; color: #9ca3af; text-decoration: line-through; }
.price-diy { font-size: 1.6rem; font-weight: 700; }

.btn { display: inline-block; padding: 0.75rem 2rem; border-radius: 8px; font-size: 0.95rem; font-weight: 600; border: none; cursor: pointer; margin-top: 1.5rem; }
.btn--apply  { background: #1d1d1f; color: #fff; }
.btn--cancel { background: #fee2e2; color: #991b1b; }

.login-wrap { max-width: 400px; margin: 4rem auto; background: #fff; padding: 2rem; border-radius: 12px; }
.login-wrap h1 { margin-bottom: 1.5rem; }
.login-wrap label { display: block; margin-bottom: 1rem; font-size: 0.9rem; }
.login-wrap input { display: block; width: 100%; padding: 0.6rem 0.75rem; border: 1px solid #d1d5db; border-radius: 6px; margin-top: 0.25rem; font-size: 0.95rem; }
.login-wrap button { width: 100%; padding: 0.75rem; background: #1d1d1f; color: #fff; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; margin-top: 0.5rem; }
.hint { font-size: 0.8rem; color: #9ca3af; margin-top: 1rem; text-align: center; }
```

- [ ] **Step 8: 프론트 화면 동작 확인**

```bash
php spark serve
```

- `http://localhost:8080/groupbuy` → 목록 표시 확인
- `http://localhost:8080/login` → 로그인 폼 확인
- user1@demo.com / password 로 로그인 → 세션 확인
- 진행중(03) 공구 상세 → 신청하기 버튼 표시 확인

- [ ] **Step 9: 커밋**

```bash
git add app/Controllers/Front/ app/Views/front/ public/assets/css/front.css
git commit -m "feat: add front-end controllers and views"
```

---

## Task 10: 관리자 컨트롤러 및 뷰

**Files:**
- Create: `app/Controllers/Admin/GroupBuyController.php`
- Create: `app/Views/admin/layout.php`
- Create: `app/Views/admin/groupbuy/list.php`
- Create: `app/Views/admin/groupbuy/form.php`
- Create: `app/Views/admin/groupbuy/detail.php`
- Create: `app/Views/admin/groupbuy/applies.php`
- Create: `app/Views/admin/settings.php`
- Create: `public/assets/css/admin.css`

- [ ] **Step 1: Admin GroupBuyController 작성**

`app/Controllers/Admin/GroupBuyController.php`:
```php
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

        // end_at 미래 검증
        if (strtotime($data['end_at']) <= time()) {
            return redirect()->back()->withInput()->with('error', '마감일은 현재 이후여야 합니다.');
        }

        // diy_price 할인율 검증
        if (! empty($data['diy_price'])) {
            $goods   = $this->goodsModel->find((int) $data['goods_no']);
            $settings = $this->settingsModel->getSettings();
            $check   = $this->service->validateDiyPrice(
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
            'basket'       => $basket,
            'progressLabel'=> GroupBuyService::getProgressLabel($basket['progress']),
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
        $price   = $basket['diy_price'] ?? $basket['goods_price'];

        foreach ($applies as $apply) {
            if ($apply['pay_status'] !== '01') continue;

            $result = NicePayMock::requestPayment($code, $price, $apply['card_no'] ?? '0000-0000-0000-0000');

            if ($result['status'] === 'success') {
                $this->applyModel->update($apply['reg_no'], [
                    'pay_status' => '02',
                    'order_no'   => $result['tid'],
                ]);
                SmsMock::send($apply['email'], 'payment_ok', [
                    'goods' => $basket['goods_name'], 'tid' => $result['tid'],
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
```

- [ ] **Step 2: 관리자 레이아웃 작성**

`app/Views/admin/layout.php`:
```php
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? '관리자') ?> — Group Buy Admin</title>
  <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
</head>
<body>
<div class="admin-wrap">
  <aside class="sidebar">
    <div class="sidebar-logo">Admin</div>
    <nav class="sidebar-nav">
      <a href="<?= base_url('admin/groupbuy') ?>">공구 목록</a>
      <a href="<?= base_url('admin/groupbuy/create') ?>">공구 등록</a>
      <a href="<?= base_url('admin/settings') ?>">설정</a>
      <a href="<?= base_url('groupbuy') ?>">← 프론트</a>
    </nav>
  </aside>
  <main class="admin-main">
    <?php if ($msg = session()->getFlashdata('success')): ?>
      <div class="alert alert--success"><?= esc($msg) ?></div>
    <?php endif; ?>
    <?php if ($msg = session()->getFlashdata('error')): ?>
      <div class="alert alert--error"><?= esc($msg) ?></div>
    <?php endif; ?>
    <?= $this->renderSection('content') ?>
  </main>
</div>
</body>
</html>
```

- [ ] **Step 3: 관리자 목록 뷰 작성**

`app/Views/admin/groupbuy/list.php`:
```php
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<div class="page-header">
  <h1>공구 목록</h1>
  <a href="<?= base_url('admin/groupbuy/create') ?>" class="btn btn--primary">+ 공구 등록</a>
</div>

<table class="data-table">
  <thead>
    <tr>
      <th>코드</th><th>상품</th><th>유형</th><th>진행상태</th>
      <th>신청/목표</th><th>달성률</th><th>마감일</th><th>관리</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($baskets as $b): ?>
      <?php $rate = \App\Models\BasketModel::calcAchievementRate((int)$b['current_qty'], (int)$b['target_qty']); ?>
      <tr>
        <td><?= esc($b['code']) ?></td>
        <td><?= esc($b['goods_name']) ?></td>
        <td><?= $b['type'] === 's' ? '싱글' : '멀티' ?></td>
        <td><span class="badge badge--<?= $b['progress'] ?>"><?= esc(\App\Services\GroupBuyService::getProgressLabel($b['progress'])) ?></span></td>
        <td><?= $b['current_qty'] ?> / <?= $b['target_qty'] ?></td>
        <td><?= $rate ?>%</td>
        <td><?= date('Y-m-d', strtotime($b['end_at'])) ?></td>
        <td>
          <a href="<?= base_url('admin/groupbuy/' . $b['code']) ?>">상세</a>
          <a href="<?= base_url('admin/groupbuy/' . $b['code'] . '/applies') ?>">신청자</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?= $this->endSection() ?>
```

- [ ] **Step 4: 공구 등록 폼 뷰 작성**

`app/Views/admin/groupbuy/form.php`:
```php
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<h1>공구 등록</h1>
<form method="post" action="<?= base_url('admin/groupbuy/create') ?>" class="admin-form">
  <?= csrf_field() ?>

  <label>상품
    <select name="goods_no" required>
      <?php foreach ($goods as $g): ?>
        <option value="<?= $g['no'] ?>"><?= esc($g['name']) ?> (<?= number_format($g['price']) ?>원)</option>
      <?php endforeach; ?>
    </select>
  </label>

  <label>유형
    <select name="type">
      <option value="s">싱글</option>
      <option value="m">멀티</option>
    </select>
  </label>

  <label>목표 수량<input type="number" name="target_qty" min="1" required></label>
  <label>공구가 (선택, 비우면 상품가 사용)<input type="number" name="diy_price" min="0"></label>
  <label>마감일시<input type="datetime-local" name="end_at" required></label>

  <label>혜택 유형
    <select name="benefit_type">
      <option value="a">관리자 수기 지급</option>
      <option value="p">포인트 자동 지급</option>
      <option value="f">적립금 자동 지급</option>
    </select>
  </label>
  <label>혜택 값<input type="number" name="benefit_value" value="0" min="0"></label>
  <label>혜택 단위
    <select name="benefit_unit">
      <option value="w">원</option>
      <option value="pe">%</option>
      <option value="po">P</option>
    </select>
  </label>

  <button type="submit" class="btn btn--primary">등록</button>
</form>

<?= $this->endSection() ?>
```

- [ ] **Step 5: 공구 상세 뷰 작성**

`app/Views/admin/groupbuy/detail.php`:
```php
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('admin/groupbuy') ?>" class="back-link">← 목록</a>
<h1><?= esc($basket['goods_name']) ?></h1>
<p class="meta">코드: <?= esc($basket['code']) ?> | 유형: <?= $basket['type'] === 's' ? '싱글' : '멀티' ?></p>

<div class="detail-grid">
  <div><strong>진행상태</strong><span class="badge badge--<?= $basket['progress'] ?>"><?= esc($progressLabel) ?></span></div>
  <div><strong>목표/현재</strong><?= $basket['target_qty'] ?> / <?= $basket['current_qty'] ?></div>
  <div><strong>마감일</strong><?= $basket['end_at'] ?></div>
  <div><strong>공구가</strong><?= number_format($basket['diy_price'] ?? $basket['goods_price']) ?>원</div>
</div>

<div class="action-section">
  <h2>상태 전환</h2>
  <?php if ($basket['progress'] === '01'): ?>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/progress') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="progress" value="03">
      <button class="btn btn--primary">▶ 공구 시작</button>
    </form>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/progress') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="progress" value="02">
      <button class="btn btn--danger">✕ 시작 전 취소</button>
    </form>
  <?php elseif ($basket['progress'] === '03'): ?>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/progress') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="progress" value="04">
      <button class="btn btn--danger">✕ 강제 취소</button>
    </form>
  <?php elseif ($basket['progress'] === '07'): ?>
    <form method="post" action="<?= base_url('admin/groupbuy/' . $basket['code'] . '/payment') ?>">
      <?= csrf_field() ?>
      <button class="btn btn--primary">💳 결제 처리 (NicePayMock)</button>
    </form>
  <?php else: ?>
    <p class="text-muted">현재 상태에서 전환 가능한 동작이 없습니다.</p>
  <?php endif; ?>
</div>

<div class="action-section">
  <a href="<?= base_url('admin/groupbuy/' . $basket['code'] . '/applies') ?>" class="btn btn--secondary">신청자 목록 보기</a>
</div>

<?= $this->endSection() ?>
```

- [ ] **Step 6: 신청자 목록 뷰 작성**

`app/Views/admin/groupbuy/applies.php`:
```php
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<a href="<?= base_url('admin/groupbuy/' . $basket['code']) ?>" class="back-link">← 상세</a>
<h1><?= esc($basket['goods_name']) ?> — 신청자 목록</h1>
<p><?= count($applies) ?>명 신청</p>

<table class="data-table">
  <thead>
    <tr><th>번호</th><th>이름</th><th>이메일</th><th>신청상태</th><th>결제상태</th><th>신청일</th></tr>
  </thead>
  <tbody>
    <?php
    $applyStatus = ['01' => '신청완료', '02' => '신청취소'];
    $payStatus   = ['01' => '미결제', '02' => '결제완료', '03' => '결제실패', '04' => '결제취소'];
    foreach ($applies as $a): ?>
      <tr>
        <td><?= $a['reg_no'] ?></td>
        <td><?= esc($a['mem_name']) ?></td>
        <td><?= esc($a['email']) ?></td>
        <td><?= $applyStatus[$a['status']] ?? '-' ?></td>
        <td><?= $payStatus[$a['pay_status']] ?? '-' ?></td>
        <td><?= $a['applied_at'] ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?= $this->endSection() ?>
```

- [ ] **Step 7: 설정 뷰 작성**

`app/Views/admin/settings.php`:
```php
<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>

<h1>전역 설정</h1>
<form method="post" action="<?= base_url('admin/settings') ?>" class="admin-form">
  <?= csrf_field() ?>
  <label>공구가 최대 할인율 (%)
    <input type="number" name="cost_rate_max" value="<?= $settings['cost_rate_max'] ?>" min="1" max="100" required>
    <span class="hint">공구 등록 시 diy_price의 할인율이 이 값을 초과하면 등록이 거부됩니다.</span>
  </label>
  <button type="submit" class="btn btn--primary">저장</button>
</form>

<?= $this->endSection() ?>
```

- [ ] **Step 8: admin.css 작성**

`public/assets/css/admin.css`:
```css
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Pretendard', 'Apple SD Gothic Neo', sans-serif; background: #f9fafb; color: #111827; font-size: 0.9rem; }
a { color: #2563eb; text-decoration: none; }

.admin-wrap { display: flex; min-height: 100vh; }
.sidebar { width: 200px; background: #1f2937; color: #f9fafb; padding: 1.5rem 1rem; flex-shrink: 0; }
.sidebar-logo { font-weight: 700; font-size: 1.1rem; margin-bottom: 2rem; color: #fff; }
.sidebar-nav { display: flex; flex-direction: column; gap: 0.5rem; }
.sidebar-nav a { color: #d1d5db; padding: 0.5rem 0.75rem; border-radius: 6px; font-size: 0.85rem; }
.sidebar-nav a:hover { background: #374151; color: #fff; }

.admin-main { flex: 1; padding: 2rem; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
.page-header h1 { font-size: 1.4rem; font-weight: 700; }

.alert { padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
.alert--success { background: #d1fae5; color: #065f46; }
.alert--error   { background: #fee2e2; color: #991b1b; }

.data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; }
.data-table th, .data-table td { padding: 0.75rem 1rem; border-bottom: 1px solid #e5e7eb; text-align: left; }
.data-table th { background: #f3f4f6; font-weight: 600; font-size: 0.8rem; text-transform: uppercase; letter-spacing: .03em; }
.data-table tr:hover td { background: #f9fafb; }

.badge { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
.badge--03 { background: #dcfce7; color: #166534; }
.badge--01 { background: #fef9c3; color: #854d0e; }
.badge--07 { background: #dbeafe; color: #1e40af; }
.badge--08 { background: #e0e7ff; color: #3730a3; }
.badge--06, .badge--04, .badge--02, .badge--09 { background: #f3f4f6; color: #6b7280; }

.btn { display: inline-block; padding: 0.5rem 1.25rem; border-radius: 6px; font-size: 0.85rem; font-weight: 600; border: none; cursor: pointer; }
.btn--primary  { background: #1f2937; color: #fff; }
.btn--secondary{ background: #e5e7eb; color: #374151; }
.btn--danger   { background: #fee2e2; color: #991b1b; }

.admin-form { max-width: 520px; background: #fff; padding: 1.5rem; border-radius: 8px; }
.admin-form label { display: block; margin-bottom: 1rem; font-weight: 500; }
.admin-form input, .admin-form select { display: block; width: 100%; margin-top: 0.3rem; padding: 0.5rem 0.75rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.9rem; }
.admin-form .hint { font-size: 0.78rem; color: #9ca3af; margin-top: 0.25rem; }

.back-link { display: inline-block; margin-bottom: 1rem; color: #6b7280; font-size: 0.85rem; }
.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; background: #fff; padding: 1.5rem; border-radius: 8px; margin: 1rem 0; }
.detail-grid > div { display: flex; flex-direction: column; gap: 0.25rem; }
.action-section { background: #fff; padding: 1.5rem; border-radius: 8px; margin-top: 1rem; display: flex; gap: 0.75rem; align-items: center; flex-wrap: wrap; }
.action-section h2 { font-size: 0.95rem; font-weight: 600; margin-right: 1rem; }
.meta { color: #6b7280; margin-bottom: 1rem; }
.text-muted { color: #9ca3af; font-size: 0.85rem; }
```

- [ ] **Step 9: 관리자 화면 동작 확인**

```bash
php spark serve
```

- admin@demo.com / password 로 로그인
- `http://localhost:8080/admin/groupbuy` → 목록 확인
- 공구 등록 폼 동작 확인
- 시작대기(01) 공구 → "공구 시작" 버튼 → 진행중(03) 전환 확인

- [ ] **Step 10: 커밋**

```bash
git add app/Controllers/Admin/ app/Views/admin/ public/assets/css/admin.css
git commit -m "feat: add admin controllers and views"
```

---

## Task 11: 포트폴리오 상세 페이지

**Files:**
- Create: `portfolio/group-buy.html` (포트폴리오 레포에 별도 커밋 예정)

> 이 파일은 `lukaplayground.github.io` 레포의 `details/group-buy.html`에 복사한다.

- [ ] **Step 1: group-buy.html 작성**

`portfolio/group-buy.html`:
```html
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Group Buy — Luka's Playground</title>
  <link rel="icon" type="image/svg+xml" href="../favicon.svg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="detail.css">
</head>
<body>
<div class="page">

  <header class="top-bar">
    <a href="../index.html" class="site-name">Luka's Playground</a>
    <a href="../index.html#projects" class="back-link">← Work</a>
  </header>

  <div class="project-header">
    <p class="project-label">Project</p>
    <h1 class="project-title">Group<br>Buy</h1>
    <p class="project-tags">PHP · CodeIgniter 4 · NicePay · Cron</p>
  </div>

  <section class="section">
    <p class="section-label">— Overview</p>
    <p class="section-text">
      고도몰(Godo Mall) 플랫폼에서 운영하던 공동구매 모듈을 CodeIgniter 4 기반
      독립 웹앱으로 재구현한 프로젝트.
      바스켓(공구) 단위로 상품을 묶어 신청자가 목표 수량을 달성하면 일괄 결제가
      진행되는 방식으로, 싱글·멀티 바스켓 유형과 9단계 진행 상태 머신을 포함한다.
    </p>
    <p class="section-text">
      사용자 화면(목록·상세·신청), 관리자 화면(공구 등록·상태 전환·신청자 관리),
      NicePay PG 연동 구조, SMS 발송 로직, Cron 배치를 MVC 레이어로 분리해 구현했다.
    </p>
  </section>

  <section class="section">
    <p class="section-label">— Core Logic</p>
    <p class="section-text">
      공구의 진행 상태는 9단계 상수로 관리되며, <code>GroupBuyService</code>가
      허용된 전환만 실행한다. 신청 시에는 바스켓 상태 확인과 중복 신청 방지를
      서비스 레이어에서 처리하고, DB의 UNIQUE 제약으로 이중 방어한다.
    </p>
    <div class="code-block"><pre>// GroupBuyService::apply() — 신청 유효성 검사
public function apply(array $basket, int $memNo): array
{
    if ($basket['progress'] !== self::STATUS_IN_PROGRESS) {
        return ['success' => false, 'message' => '신청 가능한 공구가 아닙니다.'];
    }

    $existing = $this->applyModel->findActive($basket['code'], $memNo);
    if ($existing) {
        return ['success' => false, 'message' => '이미 신청한 공구입니다.'];
    }

    $this->applyModel->insert([...]);
    $this->basketModel
        ->set('current_qty', 'current_qty + 1', false)
        ->where('code', $basket['code'])
        ->update();

    return ['success' => true, 'message' => '신청이 완료되었습니다.'];
}</pre></div>
    <p class="code-caption">app/Services/GroupBuyService.php — apply with validation</p>

    <p class="section-text">
      diy_price(공구 전용 할인가) 등록 시에는 관리자가 설정한 최대 할인율을 초과하지
      않는지 검증한다. 실시간으로 계산해 거부 메시지에 실제 할인율을 포함한다.
    </p>
    <div class="code-block"><pre>// 할인율 상한 검증
public function validateDiyPrice(int $goodsPrice, int $diyPrice, int $maxRate): array
{
    $rate = ($goodsPrice - $diyPrice) / $goodsPrice * 100;
    if ($rate > $maxRate) {
        return [
            'valid'   => false,
            'message' => "최대 할인율({$maxRate}%)을 초과했습니다. (현재 " . round($rate, 1) . "%)",
        ];
    }
    return ['valid' => true];
}</pre></div>
    <p class="code-caption">app/Services/GroupBuyService.php — discount rate validation</p>
  </section>

  <section class="section">
    <p class="section-label">— How It Works</p>
    <ol class="flow-list">
      <li>관리자가 상품을 선택하고 목표 수량·마감일·공구가를 설정해 공구를 등록한다. (상태: <code>01 시작대기</code>)</li>
      <li>관리자가 "공구 시작" 버튼을 클릭하면 상태가 <code>03 진행중</code>으로 전환되고 신청자에게 SMS가 발송된다.</li>
      <li>회원이 상세 페이지에서 신청하면 <code>gb_applies</code>에 레코드가 생성되고 <code>current_qty</code>가 증가한다. 중복 신청은 UNIQUE 제약으로 방지한다.</li>
      <li>Cron 배치(<code>php spark basket:batch</code>)가 마감된 공구를 순회해 목표 달성 여부에 따라 <code>07 결제대기</code> 또는 <code>06 미달성실패</code>로 전환한다.</li>
      <li>관리자가 결제대기 공구의 "결제 처리" 버튼을 클릭하면 NicePay Mock이 실행되고, 성공 시 <code>08 결제성공</code>으로 최종 완료된다.</li>
    </ol>
  </section>

  <section class="section">
    <p class="section-label">— Mock Services</p>
    <p class="section-text">
      실제 PG·SMS 연동 없이 구조와 데이터 흐름을 시현한다.
    </p>
    <div class="code-block"><pre>// NicePayMock — PG 연동 구조 시현
NicePayMock::requestPayment($basketCode, $amount, $cardNo)
// → ['status' => 'success', 'tid' => 'mock_GB20240101001_1704067200']

// SmsMock — writable/logs/sms.log 에 기록
SmsMock::send($phone, 'basket_complete', ['goods' => '제주 감귤 5kg'])
// [2024-01-01 12:00:00] TO:010-xxxx MSG:[공동구매] 목표 달성! 결제가 진행됩니다.

// Cron 배치 — CI4 Spark 커맨드
// $ php spark basket:batch
// [달성] GB20240101002 → 결제대기(07)
// [미달성] GB20240101003 → 미달성실패(06)</pre></div>
    <p class="code-caption">app/Services/Mock/ — NicePayMock, SmsMock / app/Commands/BasketStatusBatch.php</p>
  </section>

  <div class="cta">
    <a href="https://github.com/lukaPlayground/group-buy" target="_blank" rel="noopener" class="cta-link">View on GitHub →</a>
  </div>

</div>
</body>
</html>
```

- [ ] **Step 2: 커밋 (group-buy 레포)**

```bash
git add portfolio/
git commit -m "feat: add portfolio detail page"
```

---

## Task 12: README 및 최종 정리

**Files:**
- Create: `README.md`

- [ ] **Step 1: README.md 작성**

`README.md`:
```markdown
# Group Buy Demo

CodeIgniter 4 기반 공동구매 데모 앱. 포트폴리오용 로컬 실행 프로젝트.

## 기술 스택
- PHP 8.1+ / CodeIgniter 4
- MySQL 8.0
- NicePayMock / SmsMock (실제 연동 없음)

## 설치 및 실행

### 1. 의존성 설치
```bash
composer install
```

### 2. 환경 설정
```bash
cp env .env
# .env 에서 DB 접속 정보 수정
```

### 3. DB 생성 및 적용
```bash
mysql -u root -p -e "CREATE DATABASE group_buy_demo CHARACTER SET utf8mb4;"
mysql -u root -p group_buy_demo < db/schema.sql
mysql -u root -p group_buy_demo < db/seed.sql
```

### 4. 서버 실행
```bash
php spark serve
```

`http://localhost:8080` 접속

## 데모 계정
| 계정 | 이메일 | 비밀번호 | 권한 |
|---|---|---|---|
| 관리자 | admin@demo.com | password | admin |
| 사용자1 | user1@demo.com | password | user |
| 사용자2 | user2@demo.com | password | user |

## 주요 기능
- 공구 목록/상세/신청/취소 (사용자)
- 공구 등록·상태 전환·결제 처리·신청자 관리 (관리자)
- NicePayMock — PG 결제 흐름 시현
- SmsMock — SMS 발송 로그 기록 (`writable/logs/sms.log`)
- `php spark basket:batch` — Cron 배치 (마감 공구 상태 자동 전환)

## 진행 상태 흐름
```
01 시작대기 → 03 진행중 → 07 결제대기 → 08 결제성공
                       → 06 미달성실패
            → 04 강제취소
```
```

- [ ] **Step 2: 포트폴리오 index.html GROUP BUY 항목에 링크 추가**

`lukaplayground.github.io/index.html`에서 GROUP BUY 행을 수정:
```html
<!-- 변경 전 -->
<span class="project-link"></span>

<!-- 변경 후 -->
<a href="details/group-buy.html" class="project-link" aria-label="View Group Buy project">→</a>
```

- [ ] **Step 3: details/group-buy.html 파일을 lukaplayground.github.io 레포에 복사 후 커밋**

```bash
# lukaplayground.github.io 레포 경로로 이동 (별도 레포)
cp /Volumes/Windows/ai-code/group-buy/portfolio/group-buy.html \
   <lukaplayground.github.io 레포 경로>/details/group-buy.html
```

- [ ] **Step 4: 전체 테스트 최종 확인**

```bash
cd /Volumes/Windows/ai-code/group-buy
php spark test
php spark serve
```

확인 체크리스트:
- [ ] `http://localhost:8080/groupbuy` 목록 로드
- [ ] 로그인 → 진행중 공구 신청 → 취소
- [ ] admin으로 로그인 → 공구 등록 → 시작 → 신청자 목록
- [ ] `php spark basket:batch` 실행 → 상태 전환 확인
- [ ] `writable/logs/sms.log` SMS 로그 생성 확인

- [ ] **Step 5: 최종 커밋 및 푸시**

```bash
git add README.md portfolio/
git commit -m "docs: add README and portfolio detail page"
git push origin main
```
