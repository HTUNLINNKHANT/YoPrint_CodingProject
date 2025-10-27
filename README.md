# CSV Product Import System

Laravel application for importing and managing product data from CSV files with background queue processing.

## Features

- CSV file upload with validation (up to 50MB)
- Background processing with Laravel Horizon
- Idempotent imports (no duplicates on re-upload)
- Automatic upsert functionality for data updates
- UTF-8 encoding and BOM handling
- Comprehensive error logging

## Requirements

- PHP 8.1+
- MySQL/MariaDB
- Redis
- Composer

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

Configure database and Redis in `.env` file.

## Usage

Start the queue worker:
```bash
php artisan horizon
```

Upload CSV files at `/uploads`

Monitor processing at `/horizon`

## Required CSV Columns

- UNIQUE_KEY
- PRODUCT_TITLE
- PRODUCT_DESCRIPTION
- STYLE#
- SANMAR_MAINFRAME_COLOR
- SIZE
- COLOR_NAME
- PIECE_PRICE

## Commands

```bash
# Clear all data
php artisan db:clear

# Clear products only
php artisan db:clear --products

# Clear uploads with files
php artisan db:clear --uploads --files
```

## Documentation

- `HORIZON_SETUP.md` - Queue configuration

## License

MIT
