ALTER TABLE users ADD COLUMN fairy_plan ENUM('free','paid') NOT NULL DEFAULT 'free';
ALTER TABLE widget_fairies
  ADD COLUMN body_key VARCHAR(32) NOT NULL DEFAULT 'normal-1',
  ADD COLUMN wings_key VARCHAR(32) NOT NULL DEFAULT 'normal-1';
