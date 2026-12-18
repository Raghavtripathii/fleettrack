
CREATE TABLE vehicle_geofences (
    vehicle_id BIGINT UNSIGNED NOT NULL,
    geofence_id BIGINT UNSIGNED NOT NULL,
    last_inside BOOLEAN NOT NULL DEFAULT FALSE,

    PRIMARY KEY (vehicle_id, geofence_id),

    CONSTRAINT fk_vg_vehicle
        FOREIGN KEY (vehicle_id)
        REFERENCES vehicles(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_vg_geofence
        FOREIGN KEY (geofence_id)
        REFERENCES geofences(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
