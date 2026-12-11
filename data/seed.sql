INSERT OR IGNORE INTO routes (origin, destination, duration_minutes)
VALUES
    ('Antananarivo', 'Antsirabe', 240),
    ('Antananarivo', 'Toamasina', 420),
    ('Fianarantsoa', 'Ambositra', 180);

INSERT OR IGNORE INTO departures (route_id, departure_at, capacity, fare_amount)
SELECT id, datetime('now', '+1 day', 'start of day', '+6 hours'), 18, 25000
FROM routes
WHERE origin = 'Antananarivo' AND destination = 'Antsirabe';

INSERT OR IGNORE INTO departures (route_id, departure_at, capacity, fare_amount)
SELECT id, datetime('now', '+2 days', 'start of day', '+7 hours'), 18, 50000
FROM routes
WHERE origin = 'Antananarivo' AND destination = 'Toamasina';

INSERT OR IGNORE INTO departures (route_id, departure_at, capacity, fare_amount)
SELECT id, datetime('now', '+3 days', 'start of day', '+8 hours'), 15, 15000
FROM routes
WHERE origin = 'Fianarantsoa' AND destination = 'Ambositra';
