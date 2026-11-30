<?php

/** Find a single older deletion request by actor, exact target label, and time. */
function legacyDeleteRequestForActivity(mysqli $connect, array $activity): ?array
{
    $description = (string)($activity['description'] ?? '');
    $targetType = '';
    $targetLabel = '';
    $actorColumn = 'requested_by';
    $timeColumn = 'created_at';
    if (preg_match('/^Submitted delete request for account (.+)$/s', $description, $match)) {
        $targetType = 'account';
        $targetLabel = $match[1];
    } elseif (preg_match('/^Requested deletion of registration for (.+)$/s', $description, $match)) {
        $targetType = 'registration';
        $targetLabel = $match[1];
    } elseif (preg_match('/^Approved delete request for account (.+); account deleted\.$/s', $description, $match)) {
        $targetType = 'account';
        $targetLabel = $match[1];
        $actorColumn = 'decided_by';
        $timeColumn = 'decided_at';
    } else {
        return null;
    }
    $actorId = (int)($activity['user_id'] ?? 0);
    $activityTime = (string)($activity['activity_time'] ?? '');
    if ($actorId <= 0 || $activityTime === '') return null;
    $stmt = mysqli_prepare($connect, "SELECT dr.id, dr.requested_by, dr.reason, p.mime_type, p.original_name
        FROM delete_requests dr LEFT JOIN delete_request_proofs p ON p.request_id = dr.id
        WHERE dr.$actorColumn = ? AND dr.target_type = ? AND dr.target_label = ?
          AND dr.$timeColumn BETWEEN DATE_SUB(?, INTERVAL 60 SECOND) AND DATE_ADD(?, INTERVAL 60 SECOND)
        LIMIT 2");
    if (!$stmt) return null;
    mysqli_stmt_bind_param($stmt, 'issss', $actorId, $targetType, $targetLabel, $activityTime, $activityTime);
    $rows = [];
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($result && ($row = mysqli_fetch_assoc($result))) $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
    return count($rows) === 1 ? $rows[0] : null;
}

/** Attach deletion-request details to new logs and unambiguous older logs. */
function attachDeleteRequestDetailsToActivities(mysqli $connect, array &$activities, string $viewerRole, int $viewerId): void
{
    $requestIds = [];
    foreach ($activities as $activity) {
        $description = (string)($activity['description'] ?? '');
        if (preg_match('/^(?:Submitted|Approved) delete request #([1-9][0-9]*)\b/i', $description, $match)) {
            $requestIds[(int)$match[1]] = (int)$match[1];
        }
    }
    $details = [];
    if ($requestIds) {
        $ids = implode(',', $requestIds); // IDs were parsed as positive integers above.
        $query = "SELECT dr.id, dr.requested_by, dr.reason, p.mime_type, p.original_name
                  FROM delete_requests dr
                  LEFT JOIN delete_request_proofs p ON p.request_id = dr.id
                  WHERE dr.id IN ($ids)";
        $result = mysqli_query($connect, $query);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) $details[(int)$row['id']] = $row;
            mysqli_free_result($result);
        }
    }

    foreach ($activities as &$activity) {
        $hasId = preg_match('/^(?:Submitted|Approved) delete request #([1-9][0-9]*)\b/i', (string)($activity['description'] ?? ''), $match);
        $requestId = $hasId ? (int)$match[1] : 0;
        $detail = $hasId ? ($details[$requestId] ?? null) : legacyDeleteRequestForActivity($connect, $activity);
        if (!$detail) continue;
        if (!$hasId) $requestId = (int)$detail['id'];
        // The proof-serving endpoint permits Admins to view only their own requests.
        if ($viewerRole !== 'SuperAdmin'
            && ((int)$detail['requested_by'] !== $viewerId || (int)$activity['user_id'] !== $viewerId)) continue;
        $activity['detail_reason'] = (string)$detail['reason'];
        $activity['detail_proof_name'] = (string)($detail['original_name'] ?? '');
        $activity['detail_proof_mime'] = (string)($detail['mime_type'] ?? '');
        $activity['detail_request_id'] = $requestId;
    }
    unset($activity);
}
