
CREATE TABLE pings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    device_id BIGINT UNSIGNED NOT NULL,

    lat DECIMAL(9,6) NOT NULL,
    lng DECIMAL(9,6) NOT NULL,

    speed_kmh DECIMAL(7,2) NOT NULL DEFAULT 0,
    heading DECIMAL(6,2) NOT NULL DEFAULT 0,

    ignition BOOLEAN NOT NULL DEFAULT FALSE,

    recorded_at DATETIME NOT NULL,
    received_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_pings_device_recorded (
        device_id,
        recorded_at
    ),

    INDEX idx_pings_vehicle_recorded (
        vehicle_id,
        recorded_at
    ),

    CONSTRAINT fk_pings_vehicle
        FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id),

    CONSTRAINT fk_pings_device
        FOREIGN KEY (device_id)
        REFERENCES devices(id)
) ENGINE=InnoDB;
