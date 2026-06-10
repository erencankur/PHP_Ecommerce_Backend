-- ─────────────────────────────────────────────────────────────
-- 006 — Seed: top-level product categories (idempotent)
-- Mirrors the reference taxonomy's root nodes. Sub-categories can be
-- imported separately from database/seeders/ in later phases.
-- ─────────────────────────────────────────────────────────────

INSERT INTO categories (name, parent_id)
SELECT * FROM (
    SELECT 'Genel' AS name, CAST(NULL AS UNSIGNED) AS parent_id
    UNION ALL SELECT 'Anne ve Çocuk', NULL
    UNION ALL SELECT 'Elektronik', NULL
    UNION ALL SELECT 'Moda', NULL
    UNION ALL SELECT 'Ev ve Yaşam', NULL
    UNION ALL SELECT 'Kozmetik ve Kişisel Bakım', NULL
    UNION ALL SELECT 'Süpermarket', NULL
    UNION ALL SELECT 'Spor ve Outdoor', NULL
    UNION ALL SELECT 'Kitap ve Hobi', NULL
    UNION ALL SELECT 'Otomotiv', NULL
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE categories.name = seed.name);
