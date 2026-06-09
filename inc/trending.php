<?php
/**
 * Trending Feedback Ranking Component - CampusPulse
 *
 * Reusable business logic for ranking approved feedback by community voting
 * activity. Pages can call this component instead of duplicating SQL.
 */

function get_trending_feedback(PDO $pdo, $limit = 10, $category = '') {
    $limit = max(1, min(50, intval($limit)));
    $params = [];

    $sql = "
        SELECT
            f.*,
            u.username,
            u.profile_picture,
            COALESCE(vs.upvotes, 0) AS upvotes,
            COALESCE(vs.downvotes, 0) AS downvotes,
            (COALESCE(vs.upvotes, 0) - COALESCE(vs.downvotes, 0)) AS net_score,
            (COALESCE(vs.upvotes, 0) + COALESCE(vs.downvotes, 0)) AS total_votes
        FROM feedback f
        LEFT JOIN users u ON f.user_id = u.id
        LEFT JOIN (
            SELECT
                feedback_id,
                SUM(CASE WHEN vote = 1 THEN 1 ELSE 0 END) AS upvotes,
                SUM(CASE WHEN vote = -1 THEN 1 ELSE 0 END) AS downvotes
            FROM votes
            GROUP BY feedback_id
        ) vs ON vs.feedback_id = f.id
        WHERE f.status = 'Approved'
    ";

    if ($category !== '') {
        $sql .= " AND f.category = ?";
        $params[] = $category;
    }

    $sql .= "
        ORDER BY
            net_score DESC,
            upvotes DESC,
            total_votes DESC,
            f.created_at DESC
        LIMIT $limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($items as $index => &$item) {
        $item['rank_position'] = $index + 1;
        $item['trend_score'] = intval($item['net_score']);
    }
    unset($item);

    return $items;
}

function get_trending_stats(array $items) {
    $totalVotes = 0;
    $topScore = 0;

    foreach ($items as $item) {
        $totalVotes += intval($item['total_votes'] ?? 0);
        $topScore = max($topScore, intval($item['trend_score'] ?? 0));
    }

    return [
        'count' => count($items),
        'total_votes' => $totalVotes,
        'top_score' => $topScore,
    ];
}
