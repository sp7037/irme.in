-- Run once on existing DB if shop_orders was created before PhonePe columns were added.
-- Add PhonePe columns (do not store PhonePe transaction IDs in razorpay_* columns).
-- Run each statement; if you get "Duplicate column name", that column already exists.

ALTER TABLE shop_orders ADD COLUMN phonepe_txn_id VARCHAR(64) NULL DEFAULT NULL;
ALTER TABLE shop_orders ADD COLUMN phonepe_provider_txn_id VARCHAR(64) NULL DEFAULT NULL;
ALTER TABLE shop_orders ADD COLUMN gateway VARCHAR(20) NULL DEFAULT NULL COMMENT 'razorpay or PHONEPE';
