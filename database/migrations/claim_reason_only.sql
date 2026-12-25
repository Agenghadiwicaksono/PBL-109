-- Jadikan `reason` satu-satunya kolom alasan klaim, lalu hapus `notes`.

UPDATE `transaction`
SET `reason` = CASE
    WHEN `reason` = '' THEN `notes`
    ELSE CONCAT(`reason`, '\n\n', `notes`)
END
WHERE `notes` IS NOT NULL AND `notes` <> '';

ALTER TABLE `transaction` DROP COLUMN `notes`;
