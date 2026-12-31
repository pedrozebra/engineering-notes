-- Diagnostic alternative only: bounded ancestor expansion for four levels.
WITH RECURSIVE visible AS (
    SELECT id, parent_id FROM categories WHERE parent_id IS NULL AND is_visible = 1
    UNION ALL
    SELECT c.id, c.parent_id FROM categories c
    JOIN visible v ON c.parent_id = v.id WHERE c.is_visible = 1
), ancestry AS (
    SELECT id AS ancestor_id, id AS descendant_id FROM visible
    UNION ALL
    SELECT parent_id, id FROM visible WHERE parent_id IS NOT NULL
    UNION ALL
    SELECT p.parent_id, c.id FROM visible c JOIN visible p ON c.parent_id = p.id
    WHERE p.parent_id IS NOT NULL
    UNION ALL
    SELECT g.parent_id, c.id FROM visible c
    JOIN visible p ON c.parent_id = p.id JOIN visible g ON p.parent_id = g.id
    WHERE g.parent_id IS NOT NULL
)
SELECT a.ancestor_id, COUNT(DISTINCT pc.product_id) AS product_count
FROM ancestry a
JOIN product_categories pc ON pc.category_id = a.descendant_id
JOIN products p ON p.id = pc.product_id AND p.is_published = 1
GROUP BY a.ancestor_id
