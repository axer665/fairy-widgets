CREATE TABLE IF NOT EXISTS plan_payments (
  order_id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  plan ENUM('magic','business') NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  receipt_email VARCHAR(255) NOT NULL,
  shop_id VARCHAR(32) NOT NULL,
  is_test BOOLEAN NOT NULL,
  payment_id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin UNIQUE,
  status ENUM('pending','succeeded','canceled','review') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at TIMESTAMP NULL,
  plan_until DATE NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX (user_id,status),
  INDEX (paid_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
