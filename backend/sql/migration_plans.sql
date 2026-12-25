-- MySQL 8. Run after migration_fairy_appearance.sql, before deploying the new backend.
SET NAMES utf8mb4;
ALTER TABLE users MODIFY fairy_plan ENUM('free','paid','magic','business') NOT NULL DEFAULT 'free';
UPDATE users SET fairy_plan = 'magic' WHERE fairy_plan = 'paid';
ALTER TABLE users MODIFY fairy_plan ENUM('free','magic','business') NOT NULL DEFAULT 'free';
ALTER TABLE users ADD COLUMN plan_priority JSON NULL;
