-- Run AFTER install_membership_schema.sql AND when shop_orders exists.
-- Links memberships.linked_order_id → shop_orders.id (SET NULL on delete).

ALTER TABLE `memberships`
  ADD CONSTRAINT `fk_memberships_shop_order`
  FOREIGN KEY (`linked_order_id`) REFERENCES `shop_orders` (`id`) ON DELETE SET NULL;

-- Optional: tie last_payment_id to membership_payments (nullable circular ref — omit if problematic)
-- ALTER TABLE `memberships`
--   ADD CONSTRAINT `fk_memberships_last_payment`
--   FOREIGN KEY (`last_payment_id`) REFERENCES `membership_payments` (`id`) ON DELETE SET NULL;
