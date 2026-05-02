USE `demo`;

ALTER TABLE `user` ADD COLUMN `ROLE` varchar(20) NOT NULL DEFAULT 'student' AFTER `PW`;

INSERT INTO `user` (`AC`, `PW`, `ROLE`)
VALUES ('admin', '$2y$04$Hus3qbtelnxcnbGio7QVPeEE.4oNUR0FbMTrh2px6614AyzePSQPG', 'admin')
ON DUPLICATE KEY UPDATE `PW` = VALUES(`PW`), `ROLE` = 'admin';
