<?php
require_once '../../config.php';
header('Content-Type: application/json');

$query = $_POST['query'] ?? '';
$headsOnly = isset($_POST['heads_only']) && $_POST['heads_only'] === 'true';
$context = $_POST['context'] ?? 'individual'; // New context variable, default to individual

if (strlen($query) < 3) {
    echo json_encode([]);
    exit;
}

try {
    $sql = "
        SELECT 
            m.member_id, 
            m.first_name, 
            m.last_name, 
            m.family_id,
            f.family_name,
            (SELECT GROUP_CONCAT(CONCAT(mem.first_name, ' ', mem.last_name) SEPARATOR ', ') FROM member mem WHERE mem.family_id = f.family_id AND mem.relationship_to_head != 'Head') as members_list,
            latest_assistance.latest_request_date as member_latest_request,
            latest_release.latest_released_date as member_latest_release,
            family_assistance.latest_request_date as family_latest_request,
            family_release.latest_released_date as family_latest_release
        FROM member m
        JOIN family f ON m.family_id = f.family_id
        LEFT JOIN (
            SELECT member_id, MAX(request_date) as latest_request_date
            FROM assistance
            WHERE type != 'Family'
            GROUP BY member_id
        ) AS latest_assistance ON m.member_id = latest_assistance.member_id -- Member-based request
        LEFT JOIN (
            SELECT member_id, MAX(released_date) as latest_released_date
            FROM assistance
            WHERE status = 'Released' AND type != 'Family'
            GROUP BY member_id
        ) AS latest_release ON m.member_id = latest_release.member_id -- Member-based release
        LEFT JOIN (
            SELECT family_id, MAX(request_date) as latest_request_date
            FROM assistance WHERE type = 'Family' GROUP BY family_id
        ) AS family_assistance ON f.family_id = family_assistance.family_id -- Family-based request
        LEFT JOIN (
            SELECT family_id, MAX(released_date) as latest_released_date
            FROM assistance WHERE status = 'Released' AND type = 'Family' GROUP BY family_id
        ) AS family_release ON f.family_id = family_release.family_id -- Family-based release
        WHERE CONCAT(m.first_name, ' ', m.last_name) LIKE :query
    ";
    if ($headsOnly) {
        $sql .= " AND m.relationship_to_head = 'Head' GROUP BY f.family_id";
    } else {
        $sql .= " GROUP BY m.member_id";
    }
    $sql .= " LIMIT 10";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':query' => "%$query%"]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process results to add eligibility status
    $final_results = [];
    foreach ($results as $member) {
        $member['is_eligible'] = true;
        $member['eligibility_message'] = '';

        if ($context === 'family') {
            // Family-based eligibility check
            if ($member['family_latest_release']) {
                $lockoutEndDate = (new DateTime($member['family_latest_release']))->add(new DateInterval("P2M"));
                if ($lockoutEndDate > new DateTime()) {
                    $member['is_eligible'] = false;
                    $member['eligibility_message'] = "This family has already received assistance and is not eligible for a new request until " . $lockoutEndDate->format('F j, Y') . ".";
                }
            }
            if ($member['is_eligible'] && $member['family_latest_request']) {
                $timeSinceLastRequest = time() - strtotime($member['family_latest_request']);
                if ($timeSinceLastRequest < (15 * 60)) {
                    $remainingTime = (15 * 60) - $timeSinceLastRequest;
                    $member['is_eligible'] = false;
                    $member['eligibility_message'] = "This family has a recent request. Please wait " . floor($remainingTime / 60) . "m " . ($remainingTime % 60) . "s before submitting another.";
                }
            }
        } else {
            // Default member-based eligibility check
            if ($member['member_latest_release']) {
                $lockoutEndDate = (new DateTime($member['member_latest_release']))->add(new DateInterval("P2M"));
                if ($lockoutEndDate > new DateTime()) {
                    $member['is_eligible'] = false;
                    $member['eligibility_message'] = "This beneficiary has already received assistance and is not eligible for a new request until " . $lockoutEndDate->format('F j, Y') . ".";
                }
            }
            if ($member['is_eligible'] && $member['member_latest_request']) {
                $timeSinceLastRequest = time() - strtotime($member['member_latest_request']);
                if ($timeSinceLastRequest < (15 * 60)) {
                    $remainingTime = (15 * 60) - $timeSinceLastRequest;
                    $member['is_eligible'] = false;
                    $member['eligibility_message'] = "This beneficiary has a recent request. Please wait " . floor($remainingTime / 60) . "m " . ($remainingTime % 60) . "s before submitting another.";
                }
            }
        }
        $final_results[] = $member;
    }

    echo json_encode($final_results);
} catch (PDOException $e) {
    error_log("Search member error: " . $e->getMessage());
    echo json_encode(['error' => 'Database query failed']);
}