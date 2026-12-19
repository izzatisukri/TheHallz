<?php
session_start();
include('db_connection.php');

$msg_toast = "";
if (isset($_SESSION['toast_message'])) {
    $msg_toast = $_SESSION['toast_message'];
    unset($_SESSION['toast_message']);
}

// Kenal pasti jadual admin & kolum jika ada
$admin_table = "";
$admin_id_col = "";
$admin_name_col = "";
$admin_phone_col = "";
$admin_email_col = "";
$admin_status_col = "";

$check_admin_tbl = mysqli_query($conn, "SHOW TABLES LIKE 'admin'");
if ($check_admin_tbl && mysqli_num_rows($check_admin_tbl) > 0) {
    $admin_table = "admin";
    $cols_res = mysqli_query($conn, "SHOW COLUMNS FROM admin");
    if ($cols_res) {
        while ($c_row = mysqli_fetch_assoc($cols_res)) {
            $field = $c_row['Field'];
            if (stripos($field, 'id') !== false && $admin_id_col === "") $admin_id_col = $field;
            if (stripos($field, 'name') !== false && $admin_name_col === "") $admin_name_col = $field;
            if (stripos($field, 'phone') !== false || stripos($field, 'phonenum') !== false || stripos($field, 'tel') !== false) {
                $admin_phone_col = $field;
            }
            if (stripos($field, 'email') !== false && $admin_email_col === "") {
                $admin_email_col = $field;
            }
            if (stripos($field, 'status') !== false && $admin_status_col === "") {
                $admin_status_col = $field;
            }
        }
    }
}

// Bina WHERE & ORDER/LIMIT yang konsisten untuk baris admin yang sedang login
$admin_where_clause = "";
$admin_order_limit = " LIMIT 1";
if ($admin_id_col !== "" && isset($_SESSION['admin_id']) && $_SESSION['admin_id'] !== '') {
    $esc_id = mysqli_real_escape_string($conn, $_SESSION['admin_id']);
    $admin_where_clause = " WHERE `$admin_id_col` = '$esc_id'";
} elseif ($admin_email_col !== "" && isset($_SESSION['admin_profile_email']) && $_SESSION['admin_profile_email'] !== '') {
    $esc_sess_email = mysqli_real_escape_string($conn, $_SESSION['admin_profile_email']);
    $admin_where_clause = " WHERE `$admin_email_col` = '$esc_sess_email'";
} elseif ($admin_id_col !== "") {
    $admin_order_limit = " ORDER BY `$admin_id_col` ASC LIMIT 1";
}

// PROSES EDIT PROFILE ADMIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'update_admin_profile') {
    $new_admin_name = trim($_POST['edit_admin_name']);
    $new_admin_phone = trim($_POST['edit_admin_phone']);

    if ($new_admin_name === '') {
        $_SESSION['toast_message'] = "Please enter a name.";
    } else {
        $_SESSION['admin_profile_name'] = $new_admin_name;
        $_SESSION['admin_profile_phone'] = $new_admin_phone;

        if ($admin_table !== "" && $admin_name_col !== "") {
            $esc_name = mysqli_real_escape_string($conn, $new_admin_name);
            $esc_phone = mysqli_real_escape_string($conn, $new_admin_phone);
            $set_parts = ["`$admin_name_col` = '$esc_name'"];
            if ($admin_phone_col !== "") {
                $set_parts[] = "`$admin_phone_col` = '$esc_phone'";
            }

            $update_where = "";
            if ($admin_id_col !== "" && isset($_SESSION['admin_id']) && $_SESSION['admin_id'] !== '') {
                $esc_id = mysqli_real_escape_string($conn, $_SESSION['admin_id']);
                $update_where = " WHERE `$admin_id_col` = '$esc_id'";
            } elseif ($admin_email_col !== "" && isset($_SESSION['admin_profile_email']) && $_SESSION['admin_profile_email'] !== '') {
                $esc_sess_email = mysqli_real_escape_string($conn, $_SESSION['admin_profile_email']);
                $update_where = " WHERE `$admin_email_col` = '$esc_sess_email'";
            } elseif ($admin_id_col !== "") {
                $first_adm = mysqli_query($conn, "SELECT `$admin_id_col` FROM `$admin_table` ORDER BY `$admin_id_col` ASC LIMIT 1");
                if ($first_adm && $first_row = mysqli_fetch_assoc($first_adm)) {
                    $esc_first_id = mysqli_real_escape_string($conn, $first_row[$admin_id_col]);
                    $update_where = " WHERE `$admin_id_col` = '$esc_first_id'";
                }
            }

            $sql_update_admin = "UPDATE `$admin_table` SET " . implode(", ", $set_parts) . $update_where;
            if (mysqli_query($conn, $sql_update_admin)) {
                $_SESSION['toast_message'] = "Profile updated successfully!";
            } else {
                $_SESSION['toast_message'] = "Failed to update profile: " . mysqli_error($conn);
            }
        } else {
            $_SESSION['toast_message'] = "Profile updated successfully!";
        }
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$admin_name = isset($_SESSION['admin_profile_name']) && $_SESSION['admin_profile_name'] !== '' ? $_SESSION['admin_profile_name'] : "Admin";
$admin_phone = isset($_SESSION['admin_profile_phone']) ? $_SESSION['admin_profile_phone'] : "";
$admin_email = isset($_SESSION['admin_profile_email']) ? $_SESSION['admin_profile_email'] : "";

if ($admin_table !== "" && $admin_name_col !== "") {
    $select_cols = "`$admin_name_col`"
        . ($admin_phone_col !== "" ? ", `$admin_phone_col`" : "")
        . ($admin_email_col !== "" ? ", `$admin_email_col`" : "");
    $adm_q = mysqli_query($conn, "SELECT $select_cols FROM `$admin_table` $admin_where_clause $admin_order_limit");
    if ($adm_q && mysqli_num_rows($adm_q) > 0) {
        $adm_row = mysqli_fetch_assoc($adm_q);
        if (!empty($adm_row[$admin_name_col])) {
            $admin_name = $adm_row[$admin_name_col];
            $_SESSION['admin_profile_name'] = $admin_name;
        }
        if ($admin_phone_col !== "" && array_key_exists($admin_phone_col, $adm_row)) {
            $admin_phone = (string)$adm_row[$admin_phone_col];
            $_SESSION['admin_profile_phone'] = $admin_phone;
        }
        if ($admin_email_col !== "" && !empty($adm_row[$admin_email_col])) {
            $admin_email = $adm_row[$admin_email_col];
            $_SESSION['admin_profile_email'] = $admin_email;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $role = strtolower(trim($_POST['role']));
    
    $success = false;
    if ($role === 'client') {
        $query_update = "UPDATE client SET client_status = '$status' WHERE client_email = '$email'";
        if (mysqli_query($conn, $query_update)) {
            $success = true;
        } else {
            $query_update_fallback = "UPDATE client SET status = '$status' WHERE client_email = '$email'";
            if (mysqli_query($conn, $query_update_fallback)) { $success = true; }
        }
    } elseif ($role === 'owner') {
        $query_update = "UPDATE venue_owner SET owner_status = '$status' WHERE owner_email = '$email'";
        if (mysqli_query($conn, $query_update)) {
            $success = true;
        } else {
            $query_update_fallback = "UPDATE venue_owner SET status = '$status' WHERE owner_email = '$email'";
            if (mysqli_query($conn, $query_update_fallback)) { $success = true; }
        }
    } elseif ($role === 'admin' && $admin_table !== "" && $admin_email_col !== "") {
        $status_col = $admin_status_col !== "" ? $admin_status_col : "status";
        $query_update = "UPDATE `$admin_table` SET `$status_col` = '$status' WHERE `$admin_email_col` = '$email'";
        if (mysqli_query($conn, $query_update)) {
            $success = true;
        }
    }
    
    if ($success) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => mysqli_error($conn)]);
    }
    exit;
}

$query_client = "SELECT * FROM client";
$result_client = mysqli_query($conn, $query_client);

$query_owner = "SELECT * FROM venue_owner";
$result_owner = mysqli_query($conn, $query_owner);

$users_list = [];

if ($admin_table !== "") {
    $result_admin = mysqli_query($conn, "SELECT * FROM `$admin_table`");
    if ($result_admin && mysqli_num_rows($result_admin) > 0) {
        while ($row = mysqli_fetch_assoc($result_admin)) {
            $a_name = ($admin_name_col !== "" && isset($row[$admin_name_col])) ? $row[$admin_name_col] : (isset($row['admin_name']) ? $row['admin_name'] : 'Admin');
            $a_email = ($admin_email_col !== "" && isset($row[$admin_email_col])) ? $row[$admin_email_col] : (isset($row['admin_email']) ? $row['admin_email'] : '');
            $a_phone = ($admin_phone_col !== "" && isset($row[$admin_phone_col])) ? $row[$admin_phone_col] : (isset($row['admin_phonenum']) ? $row['admin_phonenum'] : '-');
            $status = ($admin_status_col !== "" && isset($row[$admin_status_col])) ? $row[$admin_status_col] : (isset($row['status']) ? $row['status'] : 'Active');
            $users_list[] = [
                'name'   => $a_name,
                'email'  => $a_email,
                'phone'  => $a_phone,
                'role'   => 'Admin',
                'status' => $status
            ];
        }
    }
}

if ($result_client && mysqli_num_rows($result_client) > 0) {
    while ($row = mysqli_fetch_assoc($result_client)) {
        $status = isset($row['client_status']) ? $row['client_status'] : (isset($row['status']) ? $row['status'] : 'Active');
        $users_list[] = [
            'name'  => $row['client_name'],
            'email' => $row['client_email'],
            'phone' => $row['client_phonenum'],
            'role'  => 'Client',
            'status' => $status
        ];
    }
}

if ($result_owner && mysqli_num_rows($result_owner) > 0) {
    while ($row = mysqli_fetch_assoc($result_owner)) {
        $status = isset($row['owner_status']) ? $row['owner_status'] : (isset($row['status']) ? $row['status'] : 'Active');
        $users_list[] = [
            'name'  => $row['owner_name'],
            'email' => $row['owner_email'],
            'phone' => $row['owner_phonenum'],
            'role'  => 'Owner',
            'status' => $status
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - All Users</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Google Fonts & Font Awesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --primary-burgundy: #7a224f;
            --primary-dark: #581637;
            --accent-pink: #fce4ec;
            --badge-pink: #f8bbd0;
            --bg-page: #f9f6f8;
            --text-dark: #2d3748;
            --text-muted: #718096;
            --border-color: #f0e6eb;
            --white: #ffffff;
            --radius-lg: 20px;
            --radius-md: 14px;
            --radius-sm: 8px;
            --shadow-soft: 0 10px 30px rgba(122, 34, 79, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background-color: var(--bg-page);
            color: var(--text-dark);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            position: relative;
        }

        body::after {
            content: '';
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 120px;
            background: linear-gradient(180deg, rgba(253, 237, 244, 0) 0%, rgba(248, 187, 208, 0.3) 100%);
            z-index: -1;
            pointer-events: none;
        }

        .container {
            width: 100%;
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 20px 60px 20px;
        }

        .header {
            background-color: var(--white);
            padding: 16px 35px;
            margin: 0 -20px 25px -20px;
            border-bottom: 1px solid var(--border-color);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }

        .header::after {
            content: '🌸🍃';
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            opacity: 0.15;
            font-size: 28px;
            pointer-events: none;
        }

        .logo-area {
            font-size: 28px;
            font-weight: 400;
            color: var(--primary-burgundy);
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Great Vibes', cursive;
        }

        .logo-area::before {
            content: '🌸';
            width: 38px;
            height: 38px;
            background: var(--accent-pink);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-burgundy);
            font-size: 18px;
        }

        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--text-muted);
            font-size: 14.5px;
            font-weight: 600;
            cursor: pointer;
            padding: 9px 18px;
            border-radius: 30px;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: none !important;
        }

        .nav-links a:hover {
            color: var(--primary-burgundy);
            background: var(--accent-pink);
        }

        .nav-links a.active {
            color: var(--white) !important;
            background: var(--primary-burgundy);
            box-shadow: 0 4px 12px rgba(122, 34, 79, 0.25);
            border-bottom: none !important;
            padding: 9px 18px !important;
        }

        .nav-links a.logout {
            color: var(--primary-burgundy);
        }

        .nav-links a.logout:hover {
            background-color: #fff0f3;
            color: #d32f2f;
        }

        .welcome-banner {
            background: linear-gradient(105deg, var(--primary-dark) 0%, var(--primary-burgundy) 55%, #9c2d67 100%);
            color: white;
            margin: 0 auto 30px auto;
            padding: 40px 30px;
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 1300px;
            box-shadow: 0 12px 30px rgba(88, 22, 55, 0.2);
            text-align: center;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            background: url('images/weddingVenue.jpg') center/cover no-repeat;
            opacity: 0.15;
            mask-image: linear-gradient(to bottom, rgba(0,0,0,1) 0%, rgba(0,0,0,0) 100%);
            -webkit-mask-image: linear-gradient(to bottom, rgba(0,0,0,1) 0%, rgba(0,0,0,0) 100%);
        }

        .welcome-banner h2 {
            font-family: 'Playfair Display', serif;
            font-size: 34px;
            font-weight: 600;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
            position: relative;
            z-index: 2;
        }

        .welcome-banner p {
            font-size: 16px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 400;
            position: relative;
            z-index: 2;
        }

        .content-section {
            background-color: var(--white);
            color: var(--text-dark);
            margin: 0 auto;
            padding: 35px;
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 1300px;
            position: relative;
            min-height: 320px;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--border-color);
            animation: fadeIn 0.3s ease;
        }

        .content-section.active-section {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }

        .section-title-container {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .section-header h3 {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary-burgundy);
            font-family: 'Playfair Display', serif;
        }

        .sub-nav {
            display: flex;
            gap: 20px;
        }

        .sub-nav span {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-muted);
            cursor: pointer;
            padding-bottom: 4px;
            border-bottom: 2px solid transparent;
            transition: all 0.2s ease;
        }

        .sub-nav span:hover {
            color: var(--primary-burgundy);
        }

        .sub-nav span.active-sub {
            color: var(--primary-burgundy);
            font-weight: 600;
            border-bottom: 2px solid var(--primary-burgundy);
        }

        /* Filter buttons styling (non-dropdown) */
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .filter-btn {
            background-color: var(--bg-page);
            color: var(--text-muted);
            border: 1.5px solid var(--border-color);
            padding: 7px 18px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13.5px;
            transition: all 0.2s ease;
        }

        .filter-btn:hover {
            color: var(--primary-burgundy);
            border-color: var(--primary-burgundy);
        }

        .filter-btn.active-filter {
            background-color: var(--primary-burgundy);
            color: var(--white);
            border-color: var(--primary-burgundy);
            box-shadow: 0 4px 12px rgba(122, 34, 79, 0.2);
        }

        .chart-container {
            display: none;
            max-width: 400px;
            margin: 20px auto;
        }

        .btn-delete {
            background-color: #fff5f5;
            color: #e53e3e;
            border: 1px solid #fed7d7;
            padding: 7px 16px;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.2s ease;
        }

        .btn-delete:hover {
            background-color: #e53e3e;
            color: white;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 14.5px;
        }

        th,
        td {
            padding: 16px 18px;
            border-bottom: 1px solid var(--border-color);
        }

        th {
            font-weight: 700;
            color: var(--primary-burgundy);
            background-color: var(--bg-page);
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            color: var(--text-dark);
        }

        tr:hover td {
            background-color: #fcf8fa;
        }

        td:last-child {
            white-space: nowrap;
        }

        .status-select {
            padding: 6px 12px;
            border-radius: var(--radius-sm);
            font-weight: 600;
            font-size: 13.5px;
            border: 1.5px solid #e2e8f0;
            background-color: var(--white);
            cursor: pointer;
            outline: none;
            transition: all 0.2s ease;
        }

        .status-active {
            color: #2f855a;
            background-color: #f0fff4;
            border-color: #c6f6d5;
        }

        .status-inactive {
            color: #dd6b20;
            background-color: #fffaf0;
            border-color: #feebc8;
        }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(45, 20, 35, 0.55);
            backdrop-filter: blur(5px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            display: none;
        }

        .modal-box-delete {
            background-color: var(--white);
            width: 90%;
            border-radius: var(--radius-lg);
            padding: 35px;
            color: var(--text-dark);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid var(--border-color);
            animation: modalSlideUp 0.3s ease;
            max-width: 420px;
            text-align: center;
        }

        .modal-box-edit-profile {
            background-color: var(--white);
            width: 90%;
            max-width: 480px;
            border-radius: var(--radius-lg);
            padding: 34px;
            color: var(--text-dark);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            border: 1px solid var(--border-color);
            animation: modalSlideUp 0.3s ease;
            text-align: left;
        }

        .modal-box-edit-profile h3 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #6b143e;
            margin-bottom: 20px;
        }

        .account-settings-box {
            background-color: #fcebf1;
            border-left: 4px solid #6b143e;
            border-radius: 12px;
            padding: 15px 18px;
            margin-bottom: 20px;
        }

        .account-settings-title {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            font-weight: 700;
            color: #6b143e;
            margin-bottom: 4px;
        }

        .account-settings-email {
            font-size: 13.5px;
            color: #64748b;
            font-weight: 500;
        }

        .edit-profile-group {
            margin-bottom: 16px;
        }

        .edit-profile-group label {
            display: block;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 7px;
        }

        .edit-profile-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-size: 14px;
            background-color: var(--bg-page);
            color: var(--text-dark);
            transition: all 0.2s ease;
        }

        .edit-profile-group input:focus {
            outline: none;
            background-color: var(--white);
            border-color: var(--primary-burgundy);
            box-shadow: 0 0 0 3.5px rgba(122, 34, 79, 0.12);
        }

        .edit-profile-actions {
            display: flex;
            gap: 14px;
            margin-top: 24px;
        }

        .btn-save-profile {
            flex: 1;
            background: #6b143e;
            color: var(--white);
            border: none;
            padding: 12px 20px;
            font-size: 14.5px;
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-save-profile:hover {
            background: var(--primary-dark);
        }

        .btn-profile-cancel {
            flex: 1;
            background-color: #e6ebf0;
            color: #1e293b;
            border: none;
            padding: 12px 20px;
            font-size: 14.5px;
            font-weight: 600;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-profile-cancel:hover {
            background-color: #d8dee6;
        }

        @keyframes modalSlideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 25px;
        }

        .btn-cancel {
            background-color: var(--white);
            color: var(--text-muted);
            border: 1.5px solid var(--border-color);
            padding: 11px 24px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 30px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-cancel:hover {
            background-color: var(--bg-page);
            color: var(--text-dark);
        }

        .modal-box-delete p {
            font-size: 15px;
            color: var(--text-dark);
            margin-bottom: 25px;
            line-height: 1.5;
            font-weight: 500;
        }

        .btn-confirm-ok {
            background-color: #e53e3e;
            color: var(--white);
            border: none;
            padding: 11px 24px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 30px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-confirm-ok:hover {
            background-color: #c53030;
        }

        .toast-notification {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background-color: var(--white);
            color: var(--text-dark);
            padding: 16px 24px;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            z-index: 1010;
            box-shadow: 0 12px 35px rgba(122, 34, 79, 0.15);
            border-left: 5px solid var(--primary-burgundy);

            visibility: hidden;
            opacity: 0;
            transform: translateY(-15px);
            transition: all 0.3s ease;
        }

        .toast-notification.show-toast {
            visibility: visible;
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="header">
            <div class="logo-area">TheHallz - Admin</div>
            <div class="nav-links">
                <a href="admin_dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
                <a href="admin_venues.php"><i class="fa-solid fa-building"></i> Venues</a>
                 <a href="admin_packages.php"><i class="fa-solid fa-box-archive"></i> Packages</a>
                <a href="admin_users.php" class="active"><i class="fa-solid fa-users"></i> Users</a>
                <a href="admin_bookings.php"><i class="fa-regular fa-calendar-check"></i> Bookings</a>
                <a onclick="openEditAdminProfileModal()" title="Settings / Edit Profile"><i class="fa-solid fa-gear"></i></a>
                <a class="logout" onclick="openModal('modal-logout-confirmation', this)"><i class="fa-solid fa-arrow-right-from-bracket"></i> Log out</a>
            </div>
        </div>

        <div class="welcome-banner">
            <h2 id="welcome-admin-heading">Welcome, <?php echo htmlspecialchars($admin_name); ?>!</h2>
            <p>Manage users, venues and generate reports.</p>
        </div>

        <div class="content-section" style="display: block;">
            <div class="section-header">
                <div class="section-title-container">
                    <h3>All Users</h3>
      
                    <div class="sub-nav">
                        <span id="sub-chart" onclick="toggleView('chart')">Chart</span>
                        <span id="sub-list" class="active-sub" onclick="toggleView('list')">List</span>
                    </div>
            
                </div>
            </div>

            <div id="view-chart" class="chart-container">
                <canvas id="userRoleChart"></canvas>
            </div>

            <div id="view-list" style="display: block;">
                <!-- Filter Buttons (All, Admin, Client, Owner) -->
                <div class="filter-buttons">
                    <button type="button" class="filter-btn active-filter" onclick="filterTable('all', this)">All</button>
                    <button type="button" class="filter-btn" onclick="filterTable('admin', this)">Admin</button>
                    <button type="button" class="filter-btn" onclick="filterTable('client', this)">Client</button>
                    <button type="button" class="filter-btn" onclick="filterTable('owner', this)">Owner</button>
                </div>

                <table id="table-users">
         
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
         
                            <th>Phone Number</th>
                            <th>Role</th>
                            <th>Status</th>
                        
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (!empty($users_list)) {
          
                            foreach ($users_list as $user) {
                                $currentStatus = ucfirst(strtolower(trim($user['status'])));
                                $statusClass = ($currentStatus === 'Inactive') ? 'status-inactive' : 'status-active';
                        ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($user['role']); ?></td>
                                    <td>
                                        <select class="status-select <?php echo $statusClass; ?>" 
                                                data-email="<?php echo htmlspecialchars($user['email']); ?>" 
                                                data-role="<?php echo htmlspecialchars($user['role']); ?>" 
                                                onchange="updateStatusStyle(this)">
                  
                                            <option value="Active" style="color: #2f855a;" <?php echo ($currentStatus === 'Active' || $currentStatus === '') ? 'selected' : ''; ?>>Active</option>
                                            <option value="Inactive" style="color: #dd6b20;" <?php echo ($currentStatus === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </td>
               
                                </tr>
                        <?php
                            }
                        } else {
     
                            echo "<tr><td colspan='5' style='text-align:center;'>No users found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="toast-notification" id="toast-global"></div>
 
    </div>

    <!-- MODAL: EDIT ADMIN PROFILE -->
    <div id="modal-edit-admin-profile" class="modal-overlay">
        <div class="modal-box-edit-profile">
            <h3>Edit Profile</h3>
            <div class="account-settings-box">
                <div class="account-settings-title">Account Settings</div>
                <div class="account-settings-email">Email: <?php echo htmlspecialchars($admin_email !== '' ? $admin_email : 'admin@thehallz.com'); ?></div>
            </div>
            <form id="form-edit-admin-profile" method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                <input type="hidden" name="action_type" value="update_admin_profile">
                <div class="edit-profile-group">
                    <label>Full Name</label>
                    <input type="text" id="edit-admin-name" name="edit_admin_name" value="<?php echo htmlspecialchars($admin_name); ?>" required>
                </div>
                <div class="edit-profile-group">
                    <label>Phone Number</label>
                    <input type="tel" id="edit-admin-phone" name="edit_admin_phone" value="<?php echo htmlspecialchars($admin_phone); ?>">
                </div>
                <div class="edit-profile-actions">
                    <button type="submit" class="btn-save-profile">Save Changes</button>
                    <button type="button" class="btn-profile-cancel" onclick="closeModal('modal-edit-admin-profile')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modal-delete-confirmation" class="modal-overlay">
        <div class="modal-box-delete">
            <p>Are you sure you want to delete this user?
            This action cannot be undone.</p>
            <div class="form-actions" style="justify-content: center; margin-top: 0;">
                <button type="button" class="btn-cancel" style="padding: 10px 24px;" onclick="closeModal('modal-delete-confirmation')">Cancel</button>
                <button type="button" class="btn-confirm-ok" id="btn-confirm-delete-action">Delete</button>
            </div>
        </div>
    </div>

    <div id="modal-logout-confirmation" class="modal-overlay">
        <div class="modal-box-delete">
            <p>Are you sure you want to log out?
            You will need to login again to access the panel.</p>
            <div class="form-actions" style="justify-content: center; margin-top: 0;">
                <button type="button" class="btn-cancel" style="padding: 10px 24px;" onclick="closeModal('modal-logout-confirmation')">Cancel</button>
                <button type="button" class="btn-confirm-ok" id="btn-confirm-logout-action">Log Out</button>
            </div>
        </div>
    </div>

    <script>
        let rowToDelete = null;
        let userPieChart = null;
        const adminNameVal = <?php echo json_encode($admin_name); ?>;
        const adminPhoneVal = <?php echo json_encode($admin_phone); ?>;

        function openEditAdminProfileModal() {
            document.getElementById('edit-admin-name').value = adminNameVal;
            document.getElementById('edit-admin-phone').value = adminPhoneVal;
            document.getElementById('modal-edit-admin-profile').style.display = 'flex';
        }

        // JavaScript function for table filtering (All, Admin, Client, Owner)
        function filterTable(roleType, btnElement) {
            const filterButtons = document.querySelectorAll('.filter-btn');
            filterButtons.forEach(btn => btn.classList.remove('active-filter'));
            btnElement.classList.add('active-filter');

            const rows = document.querySelectorAll('#table-users tbody tr');
            rows.forEach(row => {
                if (row.cells.length >= 4) {
                    const role = row.cells[3].textContent.trim().toLowerCase();
                    if (roleType === 'all') {
                        row.style.display = '';
                    } else if (role === roleType) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                }
            });
        }

        function updateStatusStyle(selectElement) {
            const userEmail = selectElement.getAttribute('data-email');
            const userRole = selectElement.getAttribute('data-role');
            const newStatus = selectElement.value;

            if (newStatus === "Active") {
                selectElement.classList.add('status-active');
                selectElement.classList.remove('status-inactive');
            } else if (newStatus === "Inactive") {
                selectElement.classList.add('status-inactive');
                selectElement.classList.remove('status-active');
            }

            const formData = new FormData();
            formData.append('action', 'update_status');
            formData.append('email', userEmail);
            formData.append('status', newStatus);
            formData.append('role', userRole);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.status === 'success') {
                    triggerToast("User status updated to " + newStatus + " & saved successfully!");
                } else {
                    alert("Database update failed: " + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("An error occurred while updating status in the database.");
            });
        }

        function toggleView(viewType) {
            const chartView = document.getElementById('view-chart');
            const listView = document.getElementById('view-list');
            const subChart = document.getElementById('sub-chart');
            const subList = document.getElementById('sub-list');
            if (viewType === 'chart') {
                chartView.style.display = 'block';
                listView.style.display = 'none';
                subChart.classList.add('active-sub');
                subList.classList.remove('active-sub');
                renderUserChart();
            } else {
                chartView.style.display = 'none';
                listView.style.display = 'block';
                subChart.classList.remove('active-sub');
                subList.classList.add('active-sub');
            }
        }

        function renderUserChart() {
            const rows = document.querySelectorAll('#table-users tbody tr');
            let adminCount = 0;
            let clientCount = 0;
            let ownerCount = 0;

            rows.forEach(row => {
                if (row.cells.length >= 4) {
                    const role = row.cells[3].textContent.trim().toLowerCase();
                    if (role === 'admin') {
                        adminCount++;
                    } else if (role === 'client') {
                        clientCount++;
                    } else if (role === 'owner') {
                        ownerCount++;
                    }
                }
            });
            if (userPieChart) {
                userPieChart.destroy();
            }

            const ctx = document.getElementById('userRoleChart').getContext('2d');
            userPieChart = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: ['Admin', 'Client', 'Owner'],
                    datasets: [{
                   
                        label: 'Total Users',
                        data: [adminCount, clientCount, ownerCount],
                        backgroundColor: [
                            '#ecc94b',
                            '#7a224f',
                            '#581637'
                        ],
      
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
       
                    plugins: {
                        legend: {
                            position: 'top',
                        },
        
                        title: {
                            display: true,
                            text: 'Breakdown of User Roles'
                      
                        }
                    }
                }
            });
        }

        function openModal(modalId, buttonElement) {
            document.getElementById(modalId).style.display = 'flex';
            if (modalId === 'modal-delete-confirmation') {
                rowToDelete = buttonElement.closest('tr');
                const confirmBtn = document.getElementById('btn-confirm-delete-action');
                confirmBtn.setAttribute('onclick', "confirmDelete('User Delete Successfully!')");
            }

            if (modalId === 'modal-logout-confirmation') {
                const confirmLogoutBtn = document.getElementById('btn-confirm-logout-action');
                confirmLogoutBtn.setAttribute('onclick', "confirmLogout()");
            }
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function confirmDelete(message) {
            if (rowToDelete) {
                rowToDelete.remove();
                rowToDelete = null;
            }
            closeModal('modal-delete-confirmation');
            triggerToast(message);
            if (document.getElementById('view-chart').style.display === 'block') {
                renderUserChart();
            }
        }

        function confirmLogout() {
            window.location.href = 'index.php';
        }

        function triggerToast(message) {
            const toast = document.getElementById('toast-global');
            if (toast) {
                toast.textContent = message;
                toast.classList.add('show-toast');
                setTimeout(() => {
                    toast.classList.remove('show-toast');
                }, 3000);
            }
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.style.display = 'none';
            }
        }

        window.addEventListener('DOMContentLoaded', () => {
            <?php if (!empty($msg_toast)): ?>
                triggerToast('<?php echo addslashes($msg_toast); ?>');
            <?php endif; ?>
        });
    </script>

</body>
</html>
