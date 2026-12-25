ALTER TABLE `transaction`
  ADD COLUMN `claimer_name` VARCHAR(100) NOT NULL DEFAULT '' AFTER `user_id`,
  ADD COLUMN `claimer_contact` VARCHAR(20) NOT NULL DEFAULT '' AFTER `claimer_name`;
