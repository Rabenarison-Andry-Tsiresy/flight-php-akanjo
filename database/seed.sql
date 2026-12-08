-- [B] Données de démonstration (les users sont créés par init.php, id 1 = admin)
INSERT INTO categories (name) VALUES ('Hommes'), ('Femmes'), ('Enfants'), ('Accessoires');

INSERT INTO products (category_id, name, description, size, color, price, stock) VALUES
(1, 'T-shirt basique',  'Coton 100%',        'M',  'Blanc', 25000, 40),
(1, 'Jean slim',        'Denim stretch',     'L',  'Bleu',  65000, 15),
(2, 'Robe d''été',      'Légère et fluide',  'S',  'Rouge', 55000, 12),
(2, 'Chemisier',        'Manches longues',   'M',  'Beige', 45000, 20),
(3, 'Short enfant',     'Coton',             '8A', 'Vert',  18000, 25),
(4, 'Ceinture en cuir', 'Boucle métal',      'L',  'Noir',  30000, 10);

INSERT INTO customers (name, phone, email, address) VALUES
('Rakoto Jean',  '0340000001', 'rakoto@example.com',  'Antananarivo'),
('Rasoa Marie',  '0340000002', 'rasoa@example.com',   'Antsirabe'),
('Randria Paul', '0340000003', 'randria@example.com', 'Toamasina');

-- Commande de démo : 2 x 25000 + 1 x 65000 = 115000
INSERT INTO orders (customer_id, user_id, status, total) VALUES (1, 1, 'payee', 115000);
INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES
(1, 1, 2, 25000),
(1, 2, 1, 65000);
