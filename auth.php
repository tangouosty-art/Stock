<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

function require_role(string $role): void {
  if (empty($_SESSION["user_id"]) || ($_SESSION["user_role"] ?? "") !== $role) {
    header("Location: login.php");
    exit;
  }
}

function require_admin(): void { require_role("admin"); }
function require_vendeur(): void { require_role("vendeur"); }

function is_admin(): bool { return !empty($_SESSION["user_id"]) && ($_SESSION["user_role"] ?? "") === "admin"; }
function is_vendeur(): bool { return !empty($_SESSION["user_id"]) && ($_SESSION["user_role"] ?? "") === "vendeur"; }
