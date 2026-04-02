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
