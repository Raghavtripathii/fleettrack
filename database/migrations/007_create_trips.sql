
CREATE TABLE trips (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id BIGINT UNSIGNED NOT NULL,

    started_at DATETIME NOT NULL,
    ended_at DATETIME NULL,

    start_lat DECIMAL(9,6) NOT NULL,
    start_lng DECIMAL(9,6) NOT NULL,

    end_lat DECIMAL(9,6) NULL,
    end_lng DECIMAL(9,6) NULL,

    distance_km DECIMAL(10,3) NOT NULL DEFAULT 0,
    max_speed DECIMAL(7,2) NOT NULL DEFAULT 0,
    avg_speed DECIMAL(7,2) NOT NULL DEFAULT 0,
    idle_seconds BIGINT UNSIGNED NOT NULL DEFAULT 0,

    INDEX idx_trips_vehicle_started (
        vehicle_id,
        started_at
    ),

    CONSTRAINT fk_trips_vehicle
        FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
) ENGINE=InnoDB;
