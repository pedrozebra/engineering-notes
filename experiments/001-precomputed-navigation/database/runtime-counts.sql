WITH RECURSIVE visible AS (
    SELECT id, parent_id FROM categories WHERE parent_id IS NULL AND is_visible = 1
    UNION ALL
    SELECT c.id, c.parent_id FROM categories c
    JOIN visible v ON c.parent_id = v.id WHERE c.is_visible = 1
), ancestry AS (
    SELECT id AS ancestor_id, id AS descendant_id FROM visible
    UNION ALL
    SELECT a.ancestor_id, v.id FROM ancestry a
    JOIN visible v ON v.parent_id = a.descendant_id
)
-- Keep product filtering before ancestor expansion: see runtime-design.md.
SELECT STRAIGHT_JOIN a.ancestor_id, COUNT(DISTINCT pc.product_id) AS product_count
FROM products p
JOIN product_categories pc ON pc.product_id = p.id
JOIN ancestry a ON a.descendant_id = pc.category_id
WHERE p.is_published = 1
GROUP BY a.ancestor_id
