INSERT OR IGNORE INTO categories (id, name, description)
VALUES
	(1, 'Accessoires', 'Articles de demonstration'),
	(2, 'Fournitures', 'Fournitures de demonstration');

INSERT OR IGNORE INTO products (id, category_id, name, description, price_cents)
VALUES
	(1, 1, 'Sac reutilisable', 'Produit fictif pour les essais', 1250),
	(2, 2, 'Carnet', 'Produit fictif pour les essais', 450);

INSERT OR IGNORE INTO customers (id, name, email, phone)
VALUES
	(1, 'Client de demonstration', 'demo@example.invalid', NULL);
