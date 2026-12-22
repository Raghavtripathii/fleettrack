ALTER TABLE alerts
    ADD INDEX idx_alerts_acknowledged_occurred (acknowledged_at, occurred_at),
    ADD INDEX idx_alerts_type_occurred (type, occurred_at);
