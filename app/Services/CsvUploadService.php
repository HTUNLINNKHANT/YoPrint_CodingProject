<?php

namespace App\Services;

use App\Jobs\ProcessCsvUploadJob;
use App\Models\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CsvUploadService
{
    /**
     * Allowed MIME types for CSV files.
     *
     * @var array
     */
    protected $allowedMimeTypes = [
        'text/csv',
        'text/plain',
        'application/csv',
        'application/vnd.ms-excel',
    ];

    /**
     * Required CSV columns.
     *
     * @var array
     */
    protected $requiredColumns = [
        'UNIQUE_KEY',
        'PRODUCT_TITLE',
        'PRODUCT_DESCRIPTION',
        'STYLE#',
        'SANMAR_MAINFRAME_COLOR',
        'SIZE',
        'COLOR_NAME',
        'PIECE_PRICE',
    ];

    /**
     * Maximum file size in bytes (50MB).
     *
     * @var int
     */
    protected $maxFileSize = 52428800;

    /**
     * Handle CSV file upload.
     *
     * @param UploadedFile $file
     * @return Upload
     * @throws \Exception
     */
    public function handleUpload(UploadedFile $file): Upload
    {
        // Validate the file
        $this->validateFile($file);

        // Validate CSV headers
        $this->validateCsvHeaders($file);

        // Store the file
        $storedPath = $this->storeFile($file);

        // Create upload record
        $upload = $this->createUploadRecord($file, $storedPath);

        // Dispatch background job
        $this->dispatchProcessingJob($upload);

        return $upload;
    }

    /**
     * Validate the uploaded file.
     *
     * @param UploadedFile $file
     * @return void
     * @throws \Exception
     */
    protected function validateFile(UploadedFile $file): void
    {
        // Check if file is valid
        if (!$file->isValid()) {
            $error = $file->getError();
            $errorMessage = $this->getUploadErrorMessage($error);
            throw new \Exception($errorMessage);
        }

        // Check file extension
        $extension = strtolower($file->getClientOriginalExtension());
        if ($extension !== 'csv') {
            throw new \Exception('Only CSV files are allowed. Please upload a file with .csv extension.');
        }

        // Check MIME type
        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, $this->allowedMimeTypes)) {
            throw new \Exception(
                "Invalid file type. Expected CSV file, but received a different format. Please ensure your file is saved as CSV."
            );
        }

        // Check file size
        if ($file->getSize() > $this->maxFileSize) {
            $maxSizeMB = $this->maxFileSize / 1048576;
            $actualSizeMB = round($file->getSize() / 1048576, 2);
            throw new \Exception(
                "File size ({$actualSizeMB}MB) exceeds maximum allowed size of {$maxSizeMB}MB. Please upload a smaller file."
            );
        }

        // Check if file is empty
        if ($file->getSize() === 0) {
            throw new \Exception('The uploaded file is empty. Please upload a file with data.');
        }
    }

    /**
     * Get user-friendly error message for upload errors.
     *
     * @param int $error
     * @return string
     */
    protected function getUploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The uploaded file is too large. Please upload a smaller file.',
            UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded. Please select a file.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server configuration error. Please contact support.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk. Please try again.',
            UPLOAD_ERR_EXTENSION => 'File upload was stopped by a server extension. Please contact support.',
            default => 'The uploaded file is not valid. Please try again.',
        };
    }

    /**
     * Validate CSV file headers.
     *
     * @param UploadedFile $file
     * @return void
     * @throws \Exception
     */
    protected function validateCsvHeaders(UploadedFile $file): void
    {
        $handle = @fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw new \Exception('Unable to read the CSV file. Please ensure the file is not corrupted and try again.');
        }

        try {
            // Read first line (headers)
            $headers = fgetcsv($handle);

            if ($headers === false || empty($headers)) {
                throw new \Exception('The CSV file appears to be empty or has no headers. Please check the file and try again.');
            }

            // Clean headers and remove BOM (Byte Order Mark)
            $headers = array_map(function($header) {
                $header = trim($header);
                // Remove UTF-8 BOM if present
                if (substr($header, 0, 3) === "\xEF\xBB\xBF") {
                    $header = substr($header, 3);
                }
                return $header;
            }, $headers);

            // Check if all headers are empty
            if (count(array_filter($headers)) === 0) {
                throw new \Exception('The CSV file has empty headers. Please ensure the first row contains column names.');
            }

            // Check for required columns
            $missingColumns = array_diff($this->requiredColumns, $headers);

            if (!empty($missingColumns)) {
                throw new \Exception(
                    'CSV file is missing required columns: ' .
                    implode(', ', $missingColumns) .
                    '. Please ensure your CSV file includes all required columns.'
                );
            }
        } catch (\Exception $e) {
            throw $e;
        } finally {
            fclose($handle);
        }
    }



    /**
     * Store the uploaded file.
     *
     * @param UploadedFile $file
     * @return string
     * @throws \Exception
     */
    protected function storeFile(UploadedFile $file): string
    {
        try {
            // Generate unique filename
            $storedFilename = Str::uuid() . '.csv';

            // Store file in uploads directory
            $path = $file->storeAs('uploads', $storedFilename);

            if ($path === false) {
                throw new \Exception('Failed to save the file to storage. Please try again.');
            }

            // Verify file was actually stored
            if (!Storage::exists($path)) {
                throw new \Exception('File was not saved correctly. Please try again.');
            }

            return $path;
        } catch (\Exception $e) {
            Log::error('File storage failed', [
                'filename' => $file->getClientOriginalName(),
                'error' => $e->getMessage(),
            ]);

            throw new \Exception('Unable to save the uploaded file. Please try again or contact support if the problem persists.');
        }
    }

    /**
     * Create upload record in database.
     *
     * @param UploadedFile $file
     * @param string $storedPath
     * @return Upload
     */
    protected function createUploadRecord(UploadedFile $file, string $storedPath): Upload
    {
        return Upload::create([
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => basename($storedPath),
            'file_path' => $storedPath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'status' => Upload::STATUS_PENDING,
            'processed_rows' => 0,
            'total_rows' => 0,
        ]);
    }

    /**
     * Dispatch background job to process the CSV file.
     *
     * @param Upload $upload
     * @return void
     * @throws \Exception
     */
    protected function dispatchProcessingJob(Upload $upload): void
    {
        try {
            ProcessCsvUploadJob::dispatch($upload);
        } catch (\Exception $e) {
            Log::error('Failed to dispatch processing job', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);

            // Update upload status to failed
            $upload->update([
                'status' => Upload::STATUS_FAILED,
                'error_message' => 'Failed to queue file for processing. Please try again.',
            ]);

            throw new \Exception('Unable to start file processing. Please try again or contact support.');
        }
    }

    /**
     * Get upload by ID with error handling.
     *
     * @param int $id
     * @return Upload
     * @throws \Exception
     */
    public function getUpload(int $id): Upload
    {
        $upload = Upload::find($id);

        if (!$upload) {
            throw new \Exception("Upload not found with ID: {$id}");
        }

        return $upload;
    }

    /**
     * Get all uploads ordered by most recent.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getAllUploads()
    {
        return Upload::orderBy('created_at', 'desc')->get();
    }

    /**
     * Delete upload and associated file.
     *
     * @param Upload $upload
     * @return bool
     */
    public function deleteUpload(Upload $upload): bool
    {
        try {
            // Delete file from storage
            if (Storage::exists($upload->file_path)) {
                Storage::delete($upload->file_path);
            }

            // Delete database record
            return $upload->delete();
        } catch (\Exception $e) {
            throw new \Exception('Failed to delete upload: ' . $e->getMessage());
        }
    }
}
