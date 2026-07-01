-- CPSTL Certificate Verification System
-- Migration: Add password reset token support to admins table

ALTER TABLE `admins`
  ADD COLUMN IF NOT EXISTS `reset_token` VARCHAR(64) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `reset_token_expiry` DATETIME DEFAULT NULL;
