-- Apply after migration_plans.sql and migration_plan_requests.sql.
-- Existing subscriptions keep their terms until a moderator assigns an end date.
ALTER TABLE users ADD COLUMN plan_until DATE NULL AFTER fairy_plan;
ALTER TABLE plan_requests ADD COLUMN plan_until DATE NULL AFTER target_plan;
