
CREATE TABLE vehicle_state (
    vehicle_id BIGINT UNSIGNED PRIMARY KEY,

    lat DECIMAL(9,6) NOT NULL,
    lng DECIMAL(9,6) NOT NULL,

    speed_kmh DECIMAL(7,2) NOT NULL DEFAULT 0,
    heading DECIMAL(6,2) NOT NULL DEFAULT 0,

    ignition BOOLEAN NOT NULL DEFAULT FALSE,

    status ENUM(
        'moving',
        'idle',
        'stopped',
        'offline'
    ) NOT NULL DEFAULT 'offline',

    current_trip_id BIGINT UNSIGNED NULL,
    last_ping_at DATETIME NOT NULL,

    CONSTRAINT fk_state_vehicle
        FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
