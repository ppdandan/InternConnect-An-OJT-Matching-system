-- For the original schema only. Run once.
ALTER TABLE `users`
  ADD COLUMN `program` varchar(100) DEFAULT NULL,
  ADD COLUMN `otp_code` char(6) DEFAULT NULL,
  ADD COLUMN `otp_expiration` datetime DEFAULT NULL;
