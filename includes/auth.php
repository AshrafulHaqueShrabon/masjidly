<?php
// includes/auth.php - who is logged in, and who may open a page.

// The logged-in user (user_id, full_name, role), or null for a visitor.
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Put at the top of member pages.
function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Please log in first.');
        redirect(BASE_URL . '/login.php');
    }
}

// Put at the top of every page inside admin/.
function require_admin(): void
{
    require_login();
    if (current_user()['role'] !== 'admin') {
        flash('error', 'Only committee admins can open that page.');
        redirect(BASE_URL . '/index.php');
    }
}
