ALTER TABLE trips
    ADD COLUMN device_id BIGINT UNSIGNED NULL AFTER vehicle_id,
    ADD INDEX idx_trips_device_started (device_id, started_at),
    ADD CONSTRAINT fk_trips_device
        FOREIGN KEY (device_id) REFERENCES devices(id);