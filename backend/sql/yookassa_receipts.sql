-- Выгрузка для ручного оформления чеков НПД. Только реальные платежи.
-- Сверяйте дату списания и возвраты в кабинете ЮKassa по payment_id.
SELECT payment_id, order_id, paid_at AS confirmed_at, amount AS rub,
       CONCAT('MyLittleFairy — доступ на месяц, тариф ', IF(plan='magic','Magic','Business')) AS service,
       receipt_email, status, plan_until
FROM plan_payments
WHERE is_test=0 AND paid_at IS NOT NULL
ORDER BY paid_at DESC;
