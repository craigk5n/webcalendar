<?php
require_once 'includes/init.php';

$cat_id = isset($_GET['cat_id']) ? intval($_GET['cat_id']) : 0;

// Query to get the icon blob data from the database
$query = 'SELECT cat_icon_blob, cat_icon_mime, cat_owner
  FROM webcal_categories WHERE cat_id = ?';
$res = dbi_execute($query, [$cat_id]);
$row = $res ? dbi_fetch_row($res) : false;
if ($res) {
    dbi_free_result($res);
}

// Answer "not yours" exactly like "no such icon", so that ids of private
// categories cannot be told apart from unused ones.
if (!$row || empty($row[0])
    || !in_array($row[1], ['image/gif', 'image/png'], true)
    || !category_icon_is_viewable($row[2], $login, $is_admin,
        user_is_assistant($login, $row[2]))) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $row[1]);
header('X-Content-Type-Options: nosniff');
echo $row[0];
