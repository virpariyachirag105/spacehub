CREATE DATABASE IF NOT EXISTS `spacehub_test`;
CREATE USER IF NOT EXISTS 'spacehub_test_user'@'%' IDENTIFIED BY 'test_password';
GRANT ALL PRIVILEGES ON `spacehub_test`.* TO 'spacehub_test_user'@'%';
FLUSH PRIVILEGES;
