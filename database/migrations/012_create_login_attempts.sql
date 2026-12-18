
CREATE TABLE login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,

    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_login_email_ip_time (
        email,
        ip,
        attempted_at
    )
) ENGINE=InnoDB;
