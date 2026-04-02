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
```

`.env`에서 DB 접속 정보 수정:

```
database.default.hostname = localhost
database.default.database = group_buy_demo
database.default.username = (MySQL 사용자)
database.default.password = (MySQL 비밀번호)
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

**사용자**
- 공구 목록 (싱글/멀티 필터, 진행상태 필터)
- 공구 상세 (달성률, 남은기간, 신청자수)
- 신청 / 취소

**관리자** (`/admin/groupbuy`)
- 공구 등록 (diy_price 할인율 상한 검증)
- 진행 상태 수동 전환
- 결제 처리 (NicePayMock)
- 신청자 목록

## Mock 서비스

| 서비스 | 파일 | 동작 |
|---|---|---|
| NicePay | `app/Services/Mock/NicePayMock.php` | 결제 요청/응답 구조 시현 |
| SMS | `app/Services/Mock/SmsMock.php` | `writable/logs/sms.log` 에 기록 |
| Cron 배치 | `app/Commands/BasketStatusBatch.php` | `php spark basket:batch` |

## 진행 상태 흐름

```
01 시작대기 ──(관리자 시작)──▶ 03 진행중 ──(Cron + 달성)──▶ 07 결제대기 ──(NicePay)──▶ 08 결제성공
                │                    │                              └──(실패)──▶ 09 달성후실패
                │                    └──(Cron + 미달성)──▶ 06 미달성실패
                └──(관리자 취소)──▶ 02 시작전취소
```

## 테스트

```bash
./vendor/bin/phpunit tests/Services/GroupBuyServiceTest.php
```
