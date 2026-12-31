CREATE TABLE categories (
    id INT UNSIGNED NOT NULL PRIMARY KEY,
    parent_id INT UNSIGNED NULL,
    -- MySQL UNIQUE permits multiple NULLs; the generated scope also covers roots.
    sibling_scope INT UNSIGNED GENERATED ALWAYS AS (COALESCE(parent_id, 0)) STORED,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    image_url VARCHAR(255) NULL,
    is_visible BOOLEAN NOT NULL,
    sort_order INT UNSIGNED NOT NULL,
    CONSTRAINT category_parent_fk FOREIGN KEY (parent_id) REFERENCES categories(id),
    CONSTRAINT category_id_positive CHECK (id > 0),
    CONSTRAINT category_visible_bool CHECK (is_visible IN (0, 1)),
    UNIQUE KEY category_sibling_slug (sibling_scope, slug),
    KEY category_parent_order (parent_id, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
    id INT UNSIGNED NOT NULL PRIMARY KEY,
    sku VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    is_published BOOLEAN NOT NULL,
    updated_at DATETIME NOT NULL,
    CONSTRAINT product_id_positive CHECK (id > 0),
    CONSTRAINT product_published_bool CHECK (is_published IN (0, 1)),
    KEY product_published_id (is_published, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE product_categories (
    product_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, category_id),
    KEY category_product (category_id, product_id),
    CONSTRAINT pc_product_fk FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT pc_category_fk FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE catalog_revision (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    revision BIGINT UNSIGNED NOT NULL,
    CONSTRAINT singleton_revision CHECK (id = 1)
) ENGINE=InnoDB;
INSERT INTO catalog_revision VALUES (1, 0);
