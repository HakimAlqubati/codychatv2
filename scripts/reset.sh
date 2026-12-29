#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."
php scripts/reset_live_db.php
