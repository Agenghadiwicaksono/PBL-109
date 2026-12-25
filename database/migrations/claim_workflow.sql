-- Alur klaim tanpa Satuan Umum: pengajuan -> persetujuan -> serah terima -> bukti penggunaan

ALTER TABLE `items`
  MODIFY COLUMN `status` ENUM('available','claimed','reserved','taken') NOT NULL DEFAULT 'available';

ALTER TABLE `transaction`
  MODIFY COLUMN `date_transaction` DATE NULL DEFAULT NULL,
  MODIFY COLUMN `time_transaction` TIME NULL DEFAULT NULL,
  ADD COLUMN `reason` TEXT NOT NULL DEFAULT '' AFTER `claimer_contact`,
  ADD COLUMN `handover_location` TEXT NULL DEFAULT NULL AFTER `time_transaction`,
  ADD COLUMN `proof_path` VARCHAR(255) NULL DEFAULT NULL AFTER `notes`,
  ADD COLUMN `proof_status` VARCHAR(20) NOT NULL DEFAULT 'none' AFTER `proof_path`,
  ADD COLUMN `proof_declaration` TINYINT(1) NOT NULL DEFAULT 0 AFTER `proof_status`,
  ADD COLUMN `revision_note` TEXT NULL DEFAULT NULL AFTER `proof_declaration`;

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `claim_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user` (`user_id`, `is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
