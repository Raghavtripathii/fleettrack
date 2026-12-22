ALTER TABLE vehicle_state
ADD COLUMN idle_since_at DATETIME NULL AFTER current_trip_id;