-- Jalankan sekali pada database reclaim yang sudah ada.
ALTER TABLE `transaction`
  ADD COLUMN `delivery_status` enum('pending','accepted','rejected') NOT NULL DEFAULT 'pending' AFTER `delivery_support`;
