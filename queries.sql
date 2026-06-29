-- ==============================================================================
-- Query A — Ranking de afiliados por receita
-- Objetivo: Listar os top 10 afiliados por receita líquida total.
-- Estratégia: Realiza um JOIN entre affiliates, orders e order_items, filtra
-- por pedidos com status 'approved' e 'refunded', agrupa por afiliado, calcula
-- a receita bruta (aprovada), valor reembolsado e receita líquida (bruta - reembolsada),
-- e aplica a window function DENSE_RANK() ordenada pela receita líquida.
-- ==============================================================================
SELECT 
    a.name AS affiliate_name,
    COUNT(DISTINCT o.id) AS total_orders,
    COALESCE(SUM(CASE WHEN o.status = 'approved' THEN oi.quantity * oi.price ELSE 0 END), 0) AS gross_revenue,
    COALESCE(SUM(CASE WHEN o.status = 'refunded' THEN oi.quantity * oi.price ELSE 0 END), 0) AS refunded_revenue,
    COALESCE(SUM(CASE WHEN o.status = 'approved' THEN oi.quantity * oi.price ELSE 0 END) - 
             SUM(CASE WHEN o.status = 'refunded' THEN oi.quantity * oi.price ELSE 0 END), 0) AS net_revenue,
    DENSE_RANK() OVER (
        ORDER BY COALESCE(SUM(CASE WHEN o.status = 'approved' THEN oi.quantity * oi.price ELSE 0 END) - 
                          SUM(CASE WHEN o.status = 'refunded' THEN oi.quantity * oi.price ELSE 0 END), 0) DESC
    ) AS `ranking`
FROM affiliates a
INNER JOIN orders o ON o.affiliate_id = a.id
INNER JOIN order_items oi ON oi.order_id = o.id
WHERE o.status IN ('approved', 'refunded')
  AND o.deleted_at IS NULL
GROUP BY a.id, a.name
ORDER BY net_revenue DESC
LIMIT 10;


-- ==============================================================================
-- Query B — Análise de cohort simplificada
-- Objetivo: Mostrar a contagem de pedidos novos, aprovados, cancelados e a taxa
-- de aprovação para os últimos 6 meses, garantindo que meses sem vendas apareçam como zero.
-- Estratégia: Cria uma CTE recursiva 'last_six_months' contendo as datas de início
-- dos últimos 6 meses. Outra CTE 'order_aggregates' agrupa e conta os pedidos do período.
-- Finalmente, realiza um LEFT JOIN para garantir o preenchimento com zero nos meses vazios.
-- ==============================================================================
WITH RECURSIVE last_six_months AS (
    SELECT DATE_FORMAT(NOW(), '%Y-%m-01') AS month_date, 1 AS num
    UNION ALL
    SELECT DATE_FORMAT(DATE_SUB(month_date, INTERVAL 1 MONTH), '%Y-%m-01'), num + 1
    FROM last_six_months
    WHERE num < 6
),
order_aggregates AS (
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m-01') AS order_month,
        COUNT(id) AS total_orders,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) AS approved_orders,
        COUNT(CASE WHEN status = 'cancelled' THEN 1 END) AS cancelled_orders
    FROM orders
    WHERE created_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 5 MONTH), '%Y-%m-01')
      AND deleted_at IS NULL
    GROUP BY DATE_FORMAT(created_at, '%Y-%m-01')
)
SELECT 
    DATE_FORMAT(m.month_date, '%Y-%m') AS `month`,
    COALESCE(o.total_orders, 0) AS total_orders,
    COALESCE(o.approved_orders, 0) AS approved_orders,
    COALESCE(o.cancelled_orders, 0) AS cancelled_orders,
    ROUND(
        CASE 
            WHEN COALESCE(o.total_orders, 0) > 0 THEN (COALESCE(o.approved_orders, 0) / COALESCE(o.total_orders, 0)) * 100 
            ELSE 0.0 
        END, 
        2
    ) AS approval_rate
FROM last_six_months m
LEFT JOIN order_aggregates o ON o.order_month = m.month_date
ORDER BY m.month_date ASC;


-- ==============================================================================
-- Query C — Detecção de pedidos duplicados
-- Objetivo: Encontrar pedidos suspeitos de duplicidade criados no mesmo dia, pelo
-- mesmo afiliado e com o mesmo valor total.
-- Estratégia: Cria uma CTE 'order_totals' para calcular o valor de cada pedido
-- (somatório dos itens) e agrupar pela data de criação. Em seguida, agrupa os
-- resultados por afiliado, data e valor, filtrando grupos com mais de 1 ocorrência
-- usando HAVING COUNT(*) > 1. Retorna os IDs dos pedidos agrupados com GROUP_CONCAT.
-- ==============================================================================
WITH order_totals AS (
    SELECT 
        o.id AS order_id,
        o.affiliate_id,
        DATE(o.created_at) AS order_date,
        SUM(oi.quantity * oi.price) AS total_value
    FROM orders o
    INNER JOIN order_items oi ON oi.order_id = o.id
    WHERE o.deleted_at IS NULL
    GROUP BY o.id, o.affiliate_id, DATE(o.created_at)
)
SELECT 
    affiliate_id,
    order_date,
    total_value,
    COUNT(*) AS duplicates_count,
    GROUP_CONCAT(order_id ORDER BY order_id ASC) AS order_ids
FROM order_totals
GROUP BY affiliate_id, order_date, total_value
HAVING COUNT(*) > 1
ORDER BY order_date DESC;


-- ==============================================================================
-- Query D — Produto mais vendido por afiliado
-- Objetivo: Para cada afiliado, listar o produto mais vendido (em quantidade) e a receita gerada.
-- Estratégia: Cria uma CTE 'product_sales' agregando a quantidade e receita gerada
-- de cada produto por afiliado. Uma segunda CTE 'ranked_sales' aplica a window function
-- ROW_NUMBER() particionada por afiliado e ordenada pela quantidade vendida em ordem
-- decrescente, e em caso de empate, pelo maior valor de vendas gerado (critério de desempate).
-- Por fim, filtra os registros mantendo apenas a linha de ranking 1 de cada afiliado.
-- ==============================================================================
WITH product_sales AS (
    SELECT 
        o.affiliate_id,
        oi.product_id,
        p.title AS product_title,
        SUM(oi.quantity) AS total_quantity,
        SUM(oi.quantity * oi.price) AS total_value
    FROM orders o
    INNER JOIN order_items oi ON oi.order_id = o.id
    INNER JOIN products p ON oi.product_id = p.id
    WHERE o.deleted_at IS NULL
    GROUP BY o.affiliate_id, oi.product_id, p.title
),
ranked_sales AS (
    SELECT 
        affiliate_id,
        product_id,
        product_title,
        total_quantity,
        total_value,
        ROW_NUMBER() OVER (
            PARTITION BY affiliate_id 
            ORDER BY total_quantity DESC, total_value DESC
        ) AS rn
    FROM product_sales
)
SELECT 
    affiliate_id,
    product_id,
    product_title,
    total_quantity,
    total_value
FROM ranked_sales
WHERE rn = 1;


-- ==============================================================================
-- Query E — Performance e otimização
--
-- Por que a query original é lenta:
-- 1. DATE(o.created_at) >= '2024-01-01': Aplicar funções (DATE) na coluna
--    de busca do WHERE impede o banco de utilizar índices associados a 'created_at'
--    (consulta não-sargável). Isso obriga o MySQL a realizar um FULL TABLE SCAN.
-- 2. Subquery correlacionada no WHERE: Para cada pedido correspondente às outras
--    condições, o banco precisa disparar uma subquery secundária calculando a soma
--    dos itens daquele pedido especificamente. Com 500k linhas, isso gera milhares
--    de execuções de subqueries.
-- 3. SELECT *: Retornar todas as colunas desnecessariamente aumenta a transferência
--    de dados e inviabiliza otimizações de índices de cobertura.
-- 
-- O que a versão otimizada resolve:
-- 1. o.created_at >= '2024-01-01 00:00:00': Comparação direta de valor sargável,
--    permitindo o uso imediato do índice composto `(affiliate_id, status, created_at)`
--    para varredura rápida de intervalo de datas.
-- 2. JOINs planos e GROUP BY com HAVING: Eliminamos a subquery correlacionada.
--    Os dados de order_items são acumulados em um único JOIN rápido com agrupamento,
--    e a condição de valor total (> 100) é filtrada no HAVING SUM(...).
-- ==============================================================================
SELECT 
    o.id, 
    o.affiliate_id, 
    o.status, 
    o.created_at
FROM orders o
INNER JOIN affiliates a ON o.affiliate_id = a.id
INNER JOIN order_items oi ON oi.order_id = o.id
WHERE a.status = 'active'
  AND o.created_at >= '2024-01-01 00:00:00'
  AND o.deleted_at IS NULL
GROUP BY o.id, o.affiliate_id, o.status, o.created_at
HAVING SUM(oi.quantity * oi.price) > 100
ORDER BY o.created_at DESC;
