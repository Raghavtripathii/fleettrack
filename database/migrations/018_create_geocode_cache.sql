CREATE TABLE geocode_cache (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lat DECIMAL(8,5) NOT NULL,
    lng DECIMAL(8,5) NOT NULL,
    display_name VARCHAR(500) NOT NULL,
    fetched_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_geocode_coordinates (lat, lng),
    INDEX idx_geocode_fetched_at (fetched_at)
) ENGINE=InnoDB;
