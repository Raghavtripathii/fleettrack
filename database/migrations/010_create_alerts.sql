
CREATE TABLE alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id BIGINT UNSIGNED NOT NULL,

    type ENUM(
        'overspeed',
        'geofence_enter',
        'geofence_exit',
        'idle',
        'offline'
    ) NOT NULL,

    message VARCHAR(255) NOT NULL,

    lat DECIMAL(9,6) NULL,
    lng DECIMAL(9,6) NULL,

    occurred_at DATETIME NOT NULL,

    acknowledged_by BIGINT UNSIGNED NULL,
    acknowledged_at DATETIME NULL,

    meta JSON NULL,

    INDEX idx_alerts_vehicle_occurred (
        vehicle_id,
        occurred_at
    ),

    CONSTRAINT fk_alerts_vehicle
        FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id),

    CONSTRAINT fk_alerts_user
        FOREIGN KEY (acknowledged_by)
        REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;
