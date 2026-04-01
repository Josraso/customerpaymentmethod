CREATE TABLE IF NOT EXISTS `PREFIX_customer_payment_method` (
    `id_customer_payment`  INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_customer`          INT(11) UNSIGNED NOT NULL,
    `payment_module`       VARCHAR(64) NOT NULL,
    `payment_id`           VARCHAR(64) DEFAULT NULL,
    `date_add`             DATETIME NOT NULL,
    `date_upd`             DATETIME NOT NULL,
    PRIMARY KEY (`id_customer_payment`),
    UNIQUE KEY `idx_customer` (`id_customer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
