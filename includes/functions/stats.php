<?php
/**
 * ============================================================
 * Shared monitoring statistics
 * ============================================================
 * Business rules used everywhere a tree count or survival rate is shown
 * (dashboards, maps, landing page, reports), so every screen agrees:
 *
 *  - "Trees planted" counts only VERIFIED planting records. Pending and
 *    rejected submissions are not confirmed plantings.
 *  - A planting record can be monitored many times. Only its MOST RECENT
 *    monitoring entry describes its current condition; older entries are
 *    history. (Previously every historical entry was averaged together, so
 *    an early 100% check and a later 40% check reported 70%.)
 *  - Survival rate of a group of records = total currently healthy trees /
 *    total trees planted in the monitored records x 100 — weighted by
 *    quantity, so a 5-seedling record doesn't count as much as a
 *    500-seedling one. Records with no monitoring yet are excluded (their
 *    survival is unknown, not 0%).
 *  - Per-entry survival_rate (stored on survival_monitoring) stays
 *    healthy_count / planted quantity x 100, as the app already computed it.
 */

/**
 * Derived-table SQL selecting the latest survival_monitoring row of each
 * planting record (latest monitoring_date; ties broken by newest id).
 */
function latest_monitoring_sql(): string {
    return "SELECT sm.record_id, sm.monitoring_id, sm.monitoring_date, sm.healthy_count,
                   sm.dead_count, sm.missing_count, sm.growth_stage, sm.survival_rate
            FROM survival_monitoring sm
            WHERE sm.monitoring_id = (
                SELECT sm2.monitoring_id FROM survival_monitoring sm2
                WHERE sm2.record_id = sm.record_id
                ORDER BY sm2.monitoring_date DESC, sm2.monitoring_id DESC
                LIMIT 1
            )";
}

/**
 * Overall current survival rate across all verified, monitored records.
 * Returns null when nothing has been monitored yet.
 */
function overall_survival_rate(PDO $pdo): ?float {
    $row = $pdo->query("
        SELECT SUM(lm.healthy_count) healthy, SUM(pr.quantity) planted
        FROM planting_records pr
        JOIN (" . latest_monitoring_sql() . ") lm ON lm.record_id = pr.record_id
        WHERE pr.status = 'verified'
    ")->fetch();
    if (!$row || (int) $row['planted'] <= 0) return null;
    return survival_percent((int) $row['healthy'], (int) $row['planted']);
}

/** healthy / planted x 100, clamped to 0..100 and rounded to 2 decimals. */
function survival_percent(int $healthy, int $planted): float {
    if ($planted <= 0) return 0.0;
    return round(min(100, max(0, ($healthy / $planted) * 100)), 2);
}

/**
 * Active planting sites with verified tree totals and current survival rate,
 * for the Leaflet maps. avg_survival is -1 when the site has no monitoring data.
 *
 * Each aggregate is computed in its own derived table: joining records AND
 * monitoring rows in one GROUP BY multiplied every record's quantity by its
 * number of monitoring visits.
 */
function site_map_data(PDO $pdo): array {
    $rows = $pdo->query("
        SELECT ps.site_id, ps.site_name, ps.latitude, ps.longitude, ps.barangay, ps.municipality, ps.site_type,
               COALESCE(t.tree_count, 0) tree_count,
               sv.healthy, sv.planted
        FROM planting_sites ps
        LEFT JOIN (
            SELECT site_id, SUM(quantity) tree_count
            FROM planting_records WHERE status = 'verified' GROUP BY site_id
        ) t ON t.site_id = ps.site_id
        LEFT JOIN (
            SELECT pr.site_id, SUM(lm.healthy_count) healthy, SUM(pr.quantity) planted
            FROM planting_records pr
            JOIN (" . latest_monitoring_sql() . ") lm ON lm.record_id = pr.record_id
            WHERE pr.status = 'verified'
            GROUP BY pr.site_id
        ) sv ON sv.site_id = ps.site_id
        WHERE ps.status = 'active'
        ORDER BY ps.site_name
    ")->fetchAll();

    foreach ($rows as &$r) {
        $r['tree_count'] = (int) $r['tree_count'];
        $r['avg_survival'] = ((int) $r['planted'] > 0) ? survival_percent((int) $r['healthy'], (int) $r['planted']) : -1;
        unset($r['healthy'], $r['planted']);
    }
    return $rows;
}

/**
 * Totals per month for the last $months calendar months (including the
 * current one), with zero-filled gaps so charts show a continuous timeline.
 *
 * @param string $sql  Must select `ym` (YYYY-MM) and `total`, and take one
 *                     placeholder: the first day of the earliest month.
 * @return array{labels: string[], data: int[]}
 */
function monthly_series(PDO $pdo, string $sql, int $months = 6): array {
    $start = new DateTime('first day of this month');
    $start->modify('-' . ($months - 1) . ' months');
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start->format('Y-m-d')]);
    $by_month = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $labels = []; $data = [];
    $cursor = clone $start;
    for ($i = 0; $i < $months; $i++) {
        $key = $cursor->format('Y-m');
        $labels[] = $cursor->format('M Y');
        $data[] = (int) ($by_month[$key] ?? 0);
        $cursor->modify('+1 month');
    }
    return ['labels' => $labels, 'data' => $data];
}
