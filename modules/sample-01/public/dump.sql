DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    api_token VARCHAR(128) NULL
);

CREATE TABLE products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price INT UNSIGNED NOT NULL
);

INSERT INTO users (id, name, email, password, api_token) VALUES
(1, 'Admin', 'admin@mail.com', 'password', NULL);

INSERT INTO products (id, name, price) VALUES
(1, 'Mechanical Keyboard', 750000),
(2, 'Gaming Monitor', 2400000);
