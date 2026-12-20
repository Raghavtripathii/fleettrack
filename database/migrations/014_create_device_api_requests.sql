
CREATE TABLE device_api_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    device_id BIGINT UNSIGNED NOT NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_device_api_requests_device_time (
        device_id,
        requested_at
    ),

    CONSTRAINT fk_device_api_requests_device
        FOREIGN KEY (device_id)
        REFERENCES devices(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
