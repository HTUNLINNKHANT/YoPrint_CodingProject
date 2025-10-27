# Horizon Setup and Testing Guide

## Configuration Summary

Horizon has been configured with the following settings:

### Queue Worker Configuration

-   **Connection**: Redis
-   **Queue**: default
-   **Max Processes**: 3 (local), 10 (production)
-   **Memory Limit**: 256MB
-   **Tries**: 3 attempts
-   **Timeout**: 300 seconds (5 minutes) - suitable for large CSV processing
-   **Retry After**: 300 seconds

### Dashboard Access

-   **Path**: `/horizon`
-   **Access**: Allowed in local and testing environments without authentication

## Prerequisites

### Install Redis

Redis must be running for Horizon to work. Install Redis:

**macOS (using Homebrew):**

```bash
brew install redis
brew services start redis
```

**Verify Redis is running:**

```bash
redis-cli ping
# Should return: PONG
```

## Starting Horizon

Once Redis is running, start Horizon:

```bash
php artisan horizon
```

Horizon will:

-   Start queue workers
-   Process jobs from the Redis queue
-   Provide monitoring dashboard at `/horizon`

## Testing Queue Processing

### 1. Access Horizon Dashboard

Open your browser and navigate to:

```
http://localhost:8000/horizon
```

You should see:

-   Dashboard with queue statistics
-   Active jobs
-   Completed jobs
-   Failed jobs
-   Metrics and monitoring

### 2. Test CSV Upload Job Processing

Upload a CSV file through the web interface:

```
http://localhost:8000/uploads
```

Monitor the job in Horizon:

-   Go to `/horizon`
-   Click on "Jobs" → "Pending" to see queued jobs
-   Watch as the job moves to "Processing"
-   Check "Completed" when finished
-   View job details including execution time and memory usage

### 3. Verify Job Monitoring

In Horizon dashboard, you can:

-   See real-time job processing
-   Monitor queue wait times
-   Check failed jobs and retry them
-   View job metrics and throughput
-   Monitor worker processes

### 4. Test Job Failure Handling

If a job fails:

-   It will appear in "Failed Jobs"
-   You can view the exception details
-   Retry the job from the dashboard
-   Jobs will retry up to 3 times automatically

## Common Commands

```bash
# Start Horizon
php artisan horizon

# Terminate Horizon gracefully
php artisan horizon:terminate

# Pause Horizon
php artisan horizon:pause

# Continue Horizon
php artisan horizon:continue

# Check Horizon status
php artisan horizon:status

# Clear Horizon data
php artisan horizon:clear

# Publish Horizon assets
php artisan horizon:publish
```

## Monitoring in Production

For production environments:

-   Set up proper authentication in `HorizonServiceProvider`
-   Configure supervisor to keep Horizon running
-   Monitor queue wait times and adjust `maxProcesses` as needed
-   Set up notifications for failed jobs

## Configuration Files

-   **Horizon Config**: `config/horizon.php`
-   **Queue Config**: `config/queue.php`
-   **Service Provider**: `app/Providers/HorizonServiceProvider.php`
-   **Environment**: `.env` (QUEUE_CONNECTION=redis)
