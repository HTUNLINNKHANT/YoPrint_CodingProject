<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>YoPrint File Upload</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica', 'Arial', sans-serif;
            background: #f8f9fa;
            min-height: 100vh;
            padding: 40px 20px;
        }

        .container {
            max-width: 1100px;
            margin: 0 auto;
        }

        .header {
            margin-bottom: 32px;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .header p {
            font-size: 15px;
            color: #6c757d;
        }

        .upload-section {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 32px;
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .drop-zone {
            flex: 1;
            border: 2px dashed #cbd5e0;
            background: #f8f9fa;
            border-radius: 6px;
            padding: 48px 32px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }

        .drop-zone:hover {
            border-color: #4a5568;
            background: #f1f3f5;
        }

        .drop-zone.dragover {
            border-color: #2563eb;
            background: #eff6ff;
            border-style: solid;
        }

        .drop-zone-icon {
            width: 48px;
            height: 48px;
            margin: 0 auto 16px;
            color: #6c757d;
        }

        .drop-zone-text {
            color: #495057;
            font-size: 15px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .drop-zone-hint {
            color: #6c757d;
            font-size: 13px;
        }

        .file-input {
            display: none;
        }

        .selected-file {
            color: #2563eb;
            font-weight: 500;
            margin-top: 12px;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .selected-file::before {
            content: '📄';
        }

        .upload-btn {
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 14px 32px;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .upload-btn:hover {
            background: #1d4ed8;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .upload-btn:active {
            transform: translateY(1px);
        }

        .upload-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .table-section {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }

        th {
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            color: #495057;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        th.sortable {
            cursor: pointer;
            user-select: none;
            transition: background 0.15s ease;
        }

        th.sortable:hover {
            background: #e9ecef;
        }

        td {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f3f5;
            font-size: 14px;
            color: #212529;
        }

        tbody tr {
            transition: background 0.15s ease;
        }

        tbody tr:hover {
            background: #f8f9fa;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .time-cell {
            color: #495057;
            font-size: 14px;
        }

        .relative-time {
            font-size: 13px;
            color: #6c757d;
            display: block;
            margin-top: 2px;
        }

        .filename-cell {
            font-weight: 500;
            color: #212529;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
            background: #cfe2ff;
            color: #084298;
        }

        .status-completed {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-failed {
            background: #f8d7da;
            color: #842029;
        }

        .progress-container {
            margin-top: 8px;
            width: 100%;
        }

        .progress-bar-wrapper {
            width: 100%;
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: #2563eb;
            border-radius: 3px;
            transition: width 0.3s ease;
        }

        .progress-bar.completed {
            background: #0f5132;
        }

        .progress-bar.failed {
            background: #842029;
        }

        .progress-text {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            min-width: 320px;
            max-width: 400px;
            padding: 16px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: flex-start;
            gap: 12px;
            animation: slideIn 0.3s ease;
            z-index: 1000;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }

            to {
                transform: translateX(400px);
                opacity: 0;
            }
        }

        .notification.hiding {
            animation: slideOut 0.3s ease;
        }

        .notification-success {
            background: #d1e7dd;
            border-left: 4px solid #0f5132;
            color: #0f5132;
        }

        .notification-error {
            background: #f8d7da;
            border-left: 4px solid #842029;
            color: #842029;
        }

        .notification-icon {
            font-size: 20px;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .notification-message {
            font-size: 13px;
            opacity: 0.9;
        }

        .notification-close {
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            font-size: 18px;
            padding: 0;
            opacity: 0.6;
            transition: opacity 0.2s;
            flex-shrink: 0;
        }

        .notification-close:hover {
            opacity: 1;
        }

        .connection-status {
            position: fixed;
            bottom: 20px;
            right: 20px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            display: none;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            z-index: 999;
        }

        .connection-status.offline {
            background: #f8d7da;
            color: #842029;
            display: flex;
        }

        .connection-status.reconnecting {
            background: #fff3cd;
            color: #856404;
            display: flex;
        }

        .connection-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
        }

        .connection-indicator.pulse {
            animation: pulse 1.5s ease-in-out infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.3;
            }
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
        }

        .empty-state-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
            color: #cbd5e0;
        }

        .empty-state p {
            color: #6c757d;
            font-size: 15px;
        }

        .alert {
            padding: 14px 18px;
            margin-bottom: 24px;
            border-radius: 6px;
            font-size: 14px;
            border: 1px solid;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert::before {
            font-size: 18px;
        }

        .alert-success {
            background: #d1e7dd;
            color: #0f5132;
            border-color: #badbcc;
        }

        .alert-success::before {
            content: '✓';
        }

        .alert-error {
            background: #f8d7da;
            color: #842029;
            border-color: #f5c2c7;
        }

        .alert-error::before {
            content: '⚠';
        }

        @media (max-width: 768px) {
            body {
                padding: 20px 16px;
            }

            .header h1 {
                font-size: 24px;
            }

            .upload-section {
                flex-direction: column;
                padding: 24px;
            }

            .drop-zone {
                padding: 32px 20px;
            }

            .upload-btn {
                width: 100%;
            }

            table {
                font-size: 13px;
            }

            th,
            td {
                padding: 12px 16px;
            }

            .time-cell {
                font-size: 13px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>File Upload</h1>
            <p>Upload and manage your CSV files</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-error">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-error">
                @foreach($errors->all() as $error)
                    {{ $error }}<br>
                @endforeach
            </div>
        @endif

        <form action="{{ route('uploads.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
            @csrf
            <div class="upload-section">
                <div class="drop-zone" id="dropZone">
                    <svg class="drop-zone-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                        </path>
                    </svg>
                    <div class="drop-zone-text">Click to select or drag and drop</div>
                    <div class="drop-zone-hint">CSV files only</div>
                    <div class="selected-file" id="selectedFile"></div>
                    <input type="file" name="csv_file" id="csv_file" class="file-input" accept=".csv,text/csv" required>
                </div>
                <button type="submit" class="upload-btn" id="uploadBtn">Upload File</button>
            </div>
        </form>

        <div class="table-section">
            @if($uploads->isEmpty())
                <div class="empty-state">
                    <svg class="empty-state-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                        </path>
                    </svg>
                    <p>No uploads yet. Upload your first file to get started.</p>
                </div>
            @else
                <table>
                    <thead>
                        <tr>
                            <th class="sortable">Time</th>
                            <th>File Name</th>
                            <th>Status</th>
                            <th>Progress</th>
                        </tr>
                    </thead>
                    <tbody id="uploadsTableBody">
                        @foreach($uploads as $upload)
                            <tr data-upload-id="{{ $upload->id }}">
                                <td class="time-cell">
                                    {{ $upload->created_at->format('M j, Y g:i A') }}
                                    <span class="relative-time">{{ $upload->created_at->diffForHumans() }}</span>
                                </td>
                                <td class="filename-cell">{{ $upload->original_filename }}</td>
                                <td>
                                    <span class="status-badge status-{{ $upload->status }}">
                                        {{ $upload->status }}
                                    </span>
                                </td>
                                <td>
                                    @php
                                        $progressPercentage = $upload->total_rows > 0
                                            ? round(($upload->processed_rows / $upload->total_rows) * 100, 2)
                                            : 0;
                                    @endphp
                                    <div class="progress-container">
                                        <div class="progress-bar-wrapper">
                                            <div class="progress-bar @if($upload->status === 'completed') completed @elseif($upload->status === 'failed') failed @endif"
                                                style="width: {{ $progressPercentage }}%;">
                                            </div>
                                        </div>
                                        <div class="progress-text">
                                            @if($upload->total_rows > 0)
                                                {{ number_format($upload->processed_rows) }} /
                                                {{ number_format($upload->total_rows) }} rows
                                            @else
                                                {{ $upload->status === 'pending' ? 'Waiting...' : 'Initializing...' }}
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <!-- Notification Container -->
    <div id="notificationContainer"></div>

    <!-- Connection Status Indicator -->
    <div id="connectionStatus" class="connection-status">
        <span class="connection-indicator"></span>
        <span id="connectionStatusText">Connection lost</span>
    </div>

    <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('csv_file');
        const selectedFile = document.getElementById('selectedFile');
        const uploadBtn = document.getElementById('uploadBtn');
        const uploadForm = document.getElementById('uploadForm');
        const uploadsTableBody = document.getElementById('uploadsTableBody');
        const notificationContainer = document.getElementById('notificationContainer');
        const connectionStatus = document.getElementById('connectionStatus');
        const connectionStatusText = document.getElementById('connectionStatusText');

        // Polling configuration
        let pollingInterval = null;
        let pollingIntervalMs = 2000; // Poll every 2 seconds
        let consecutiveErrors = 0;
        let maxConsecutiveErrors = 3;
        let uploadStatuses = new Map(); // Track previous statuses

        // Click to select file
        dropZone.addEventListener('click', () => {
            fileInput.click();
        });

        // File selected
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                selectedFile.textContent = file.name;
            }
        });

        // Drag and drop
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });

        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');

            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                selectedFile.textContent = files[0].name;
            }
        });

        // Form submission
        uploadForm.addEventListener('submit', (e) => {
            if (!fileInput.files.length) {
                e.preventDefault();
                showNotification(
                    'No File Selected',
                    'Please select a CSV file to upload.',
                    'error'
                );
                return;
            }

            const file = fileInput.files[0];

            // Validate file type
            if (!file.name.toLowerCase().endsWith('.csv')) {
                e.preventDefault();
                showNotification(
                    'Invalid File Type',
                    'Only CSV files are allowed. Please select a .csv file.',
                    'error'
                );
                return;
            }

            // Validate file size (50MB max)
            const maxSize = 50 * 1024 * 1024; // 50MB in bytes
            if (file.size > maxSize) {
                e.preventDefault();
                const fileSizeMB = (file.size / (1024 * 1024)).toFixed(2);
                showNotification(
                    'File Too Large',
                    `File size (${fileSizeMB}MB) exceeds the maximum allowed size of 50MB. Please upload a smaller file.`,
                    'error',
                    8000
                );
                return;
            }

            // Validate file is not empty
            if (file.size === 0) {
                e.preventDefault();
                showNotification(
                    'Empty File',
                    'The selected file is empty. Please select a file with data.',
                    'error'
                );
                return;
            }

            uploadBtn.disabled = true;
            uploadBtn.textContent = 'Uploading...';
        });

        // Auto-hide alerts
        document.addEventListener('DOMContentLoaded', () => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                }, 5000);
            });

            // Initialize upload statuses from current table
            initializeUploadStatuses();

            // Start polling for updates
            startPolling();
        });

        /**
         * Initialize the upload statuses map from the current table
         */
        function initializeUploadStatuses() {
            const rows = uploadsTableBody?.querySelectorAll('tr[data-upload-id]');
            if (rows) {
                rows.forEach(row => {
                    const uploadId = row.getAttribute('data-upload-id');
                    const statusBadge = row.querySelector('.status-badge');
                    if (statusBadge) {
                        const status = statusBadge.textContent.trim();
                        uploadStatuses.set(uploadId, status);
                    }
                });
            }
        }

        /**
         * Start polling for upload status updates
         */
        function startPolling() {
            if (pollingInterval) {
                clearInterval(pollingInterval);
            }

            pollingInterval = setInterval(() => {
                fetchUploadStatuses();
            }, pollingIntervalMs);

            // Initial fetch
            fetchUploadStatuses();
        }

        /**
         * Stop polling
         */
        function stopPolling() {
            if (pollingInterval) {
                clearInterval(pollingInterval);
                pollingInterval = null;
            }
        }

        /**
         * Fetch upload statuses from API
         */
        async function fetchUploadStatuses() {
            try {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 10000); // 10 second timeout

                const response = await fetch('/api/uploads', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    signal: controller.signal
                });

                clearTimeout(timeoutId);

                if (!response.ok) {
                    // Handle specific HTTP errors
                    if (response.status === 500) {
                        throw new Error('Server error occurred. Retrying...');
                    } else if (response.status === 503) {
                        throw new Error('Service temporarily unavailable. Retrying...');
                    } else if (response.status === 429) {
                        throw new Error('Too many requests. Slowing down...');
                    } else {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                }

                const result = await response.json();
                const uploads = result.data || [];

                // Reset error counter on success
                consecutiveErrors = 0;
                hideConnectionError();

                // Update the UI with new data
                updateUploadsTable(uploads);

                // Check if we should stop polling (all uploads are completed or failed)
                const hasActiveUploads = uploads.some(upload =>
                    upload.status === 'pending' || upload.status === 'processing'
                );

                if (!hasActiveUploads && uploads.length > 0) {
                    // Still poll but less frequently when nothing is active
                    if (pollingIntervalMs === 2000) {
                        stopPolling();
                        pollingIntervalMs = 10000; // Poll every 10 seconds
                        startPolling();
                    }
                } else if (hasActiveUploads && pollingIntervalMs === 10000) {
                    // Speed up polling when there are active uploads
                    stopPolling();
                    pollingIntervalMs = 2000;
                    startPolling();
                }

            } catch (error) {
                console.error('Error fetching upload statuses:', error);
                consecutiveErrors++;

                // Handle different error types
                if (error.name === 'AbortError') {
                    console.warn('Request timeout - network may be slow');
                    showConnectionError('reconnecting', 'Connection slow - retrying...');
                } else if (error.message.includes('Failed to fetch') || error.message.includes('NetworkError')) {
                    console.warn('Network error - connection may be offline');
                    showConnectionError('offline', 'Connection lost - retrying...');
                } else {
                    console.warn('API error:', error.message);
                }

                if (consecutiveErrors >= maxConsecutiveErrors) {
                    showConnectionError('offline', 'Unable to connect. Retrying...');

                    // Implement exponential backoff
                    if (pollingIntervalMs < 30000) {
                        stopPolling();
                        pollingIntervalMs = Math.min(pollingIntervalMs * 1.5, 30000);
                        startPolling();
                    }
                } else if (consecutiveErrors === 1) {
                    // Show reconnecting status on first error
                    showConnectionError('reconnecting', 'Reconnecting...');
                }
            }
        }

        /**
         * Update the uploads table with new data
         */
        function updateUploadsTable(uploads) {
            if (!uploadsTableBody) return;

            uploads.forEach(upload => {
                const row = uploadsTableBody.querySelector(`tr[data-upload-id="${upload.id}"]`);

                if (row) {
                    // Update existing row
                    updateUploadRow(row, upload);
                } else {
                    // Add new row (new upload was created)
                    prependUploadRow(upload);
                }
            });
        }

        /**
         * Update an existing upload row
         */
        function updateUploadRow(row, upload) {
            const previousStatus = uploadStatuses.get(upload.id.toString());
            const currentStatus = upload.status;

            // Update status badge
            const statusBadge = row.querySelector('.status-badge');
            if (statusBadge) {
                statusBadge.className = `status-badge status-${currentStatus}`;
                statusBadge.textContent = currentStatus;
            }

            // Update progress bar
            const progressBar = row.querySelector('.progress-bar');
            if (progressBar) {
                const percentage = upload.progress_percentage || 0;
                progressBar.style.width = `${percentage}%`;

                // Update progress bar color based on status
                progressBar.className = 'progress-bar';
                if (currentStatus === 'completed') {
                    progressBar.classList.add('completed');
                } else if (currentStatus === 'failed') {
                    progressBar.classList.add('failed');
                }
            }

            // Update progress text
            const progressText = row.querySelector('.progress-text');
            if (progressText) {
                if (currentStatus === 'failed' && upload.error_message) {
                    // Show error message in progress text
                    progressText.textContent = upload.error_message;
                    progressText.style.color = '#842029';
                } else if (upload.total_rows > 0) {
                    progressText.textContent = `${formatNumber(upload.processed_rows)} / ${formatNumber(upload.total_rows)} rows`;
                    progressText.style.color = '#6c757d';
                } else {
                    progressText.textContent = currentStatus === 'pending' ? 'Waiting...' : 'Initializing...';
                    progressText.style.color = '#6c757d';
                }
            }

            // Show notification if status changed to completed or failed
            if (previousStatus && previousStatus !== currentStatus) {
                if (currentStatus === 'completed') {
                    showNotification(
                        'Upload Complete',
                        `${upload.original_filename} has been processed successfully. ${formatNumber(upload.processed_rows)} rows imported.`,
                        'success'
                    );
                } else if (currentStatus === 'failed') {
                    const errorMsg = upload.error_message || 'An error occurred while processing the file. Please try again.';
                    showNotification(
                        'Upload Failed',
                        `${upload.original_filename}: ${errorMsg}`,
                        'error',
                        10000 // Show error notifications longer
                    );
                }
            }

            // Update stored status
            uploadStatuses.set(upload.id.toString(), currentStatus);
        }

        /**
         * Prepend a new upload row to the table
         */
        function prependUploadRow(upload) {
            const row = document.createElement('tr');
            row.setAttribute('data-upload-id', upload.id);

            const createdAt = new Date(upload.created_at);
            const timeString = formatDate(createdAt);
            const relativeTime = getRelativeTime(createdAt);

            const percentage = upload.progress_percentage || 0;
            const progressBarClass = upload.status === 'completed' ? 'completed' : (upload.status === 'failed' ? 'failed' : '');

            row.innerHTML = `
                <td class="time-cell">
                    ${timeString}
                    <span class="relative-time">${relativeTime}</span>
                </td>
                <td class="filename-cell">${escapeHtml(upload.original_filename)}</td>
                <td>
                    <span class="status-badge status-${upload.status}">
                        ${upload.status}
                    </span>
                </td>
                <td>
                    <div class="progress-container">
                        <div class="progress-bar-wrapper">
                            <div class="progress-bar ${progressBarClass}" style="width: ${percentage}%"></div>
                        </div>
                        <div class="progress-text">
                            ${upload.total_rows > 0
                    ? `${formatNumber(upload.processed_rows)} / ${formatNumber(upload.total_rows)} rows`
                    : (upload.status === 'pending' ? 'Waiting...' : 'Initializing...')
                }
                        </div>
                    </div>
                </td>
            `;

            uploadsTableBody.insertBefore(row, uploadsTableBody.firstChild);
            uploadStatuses.set(upload.id.toString(), upload.status);

            // Show notification for new upload
            showNotification(
                'Upload Started',
                `${upload.original_filename} is being processed.`,
                'success'
            );
        }

        /**
         * Show a notification
         */
        function showNotification(title, message, type = 'success', duration = 5000) {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;

            const icon = type === 'success' ? '✓' : '⚠';

            notification.innerHTML = `
                <div class="notification-icon">${icon}</div>
                <div class="notification-content">
                    <div class="notification-title">${escapeHtml(title)}</div>
                    <div class="notification-message">${escapeHtml(message)}</div>
                </div>
                <button class="notification-close" onclick="this.parentElement.remove()">×</button>
            `;

            notificationContainer.appendChild(notification);

            // Auto-remove after specified duration
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.classList.add('hiding');
                    setTimeout(() => {
                        notification.remove();
                    }, 300);
                }
            }, duration);
        }

        /**
         * Show connection error indicator
         */
        function showConnectionError(type = 'offline', message = 'Connection lost') {
            connectionStatus.className = `connection-status ${type}`;
            connectionStatusText.textContent = message;
            const indicator = connectionStatus.querySelector('.connection-indicator');
            if (indicator) {
                if (type === 'reconnecting') {
                    indicator.classList.add('pulse');
                } else {
                    indicator.classList.remove('pulse');
                }
            }
        }

        /**
         * Hide connection error indicator
         */
        function hideConnectionError() {
            connectionStatus.className = 'connection-status';
            connectionStatus.style.display = 'none';

            // Reset polling interval to normal if it was slowed down
            if (pollingIntervalMs > 2000) {
                const hasActiveUploads = Array.from(uploadStatuses.values()).some(status =>
                    status === 'pending' || status === 'processing'
                );

                if (hasActiveUploads) {
                    stopPolling();
                    pollingIntervalMs = 2000;
                    startPolling();
                }
            }
        }

        /**
         * Format a number with commas
         */
        function formatNumber(num) {
            return new Intl.NumberFormat().format(num);
        }

        /**
         * Format a date
         */
        function formatDate(date) {
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const month = months[date.getMonth()];
            const day = date.getDate();
            const year = date.getFullYear();
            let hours = date.getHours();
            const minutes = date.getMinutes().toString().padStart(2, '0');
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;

            return `${month} ${day}, ${year} ${hours}:${minutes} ${ampm}`;
        }

        /**
         * Get relative time string
         */
        function getRelativeTime(date) {
            const now = new Date();
            const diffMs = now - date;
            const diffSecs = Math.floor(diffMs / 1000);
            const diffMins = Math.floor(diffSecs / 60);
            const diffHours = Math.floor(diffMins / 60);
            const diffDays = Math.floor(diffHours / 24);

            if (diffSecs < 60) return 'just now';
            if (diffMins < 60) return `${diffMins} minute${diffMins !== 1 ? 's' : ''} ago`;
            if (diffHours < 24) return `${diffHours} hour${diffHours !== 1 ? 's' : ''} ago`;
            if (diffDays < 30) return `${diffDays} day${diffDays !== 1 ? 's' : ''} ago`;

            return date.toLocaleDateString();
        }

        /**
         * Escape HTML to prevent XSS
         */
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Clean up on page unload
        window.addEventListener('beforeunload', () => {
            stopPolling();
        });
    </script>
</body>

</html>