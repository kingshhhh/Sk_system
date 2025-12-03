<?php
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function formatCurrency($amount) {
    return '₱' . number_format($amount, 2);
}

function getStatusBadge($status) {
    $badges = [
        'pending' => 'badge-warning',
        'ongoing' => 'badge-info',
        'completed' => 'badge-success'
    ];
    return $badges[$status] ?? 'badge-secondary';
}
?>