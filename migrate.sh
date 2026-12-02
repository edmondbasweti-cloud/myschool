#!/bin/bash

# Database Migration Script for Linux/Mac
# This script runs all database migrations

echo ""
echo "========================================"
echo "  E2060 School - Database Migration"
echo "========================================"
echo ""

# Check if PHP is available
if ! command -v php &> /dev/null; then
    echo "Error: PHP is not installed or not in PATH"
    echo "Please install PHP first"
    exit 1
fi

# Run the migration script
php database/migrate.php

# Check if migration was successful
if [ $? -eq 0 ]; then
    echo ""
    echo "✓ Database migration completed successfully!"
else
    echo ""
    echo "✗ Migration failed! Check the errors above."
    exit 1
fi
