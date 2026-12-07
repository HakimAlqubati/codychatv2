<?php
if (!defined('BOOM')) {
    die();
}
// Intentionally preserve boom_store, aps_store_purchases, and boom_users profile columns.
// Uninstalling the UI must not silently delete users' paid items or purchase history.
?>