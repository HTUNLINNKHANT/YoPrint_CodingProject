<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessCsvUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 600;

    /**
     * The upload instance.
     *
     * @var Upload
     */
    protected $upload;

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
     * Chunk size for processing large CSV files.
     *
     * @var int
     */
    protected $chunkSize = 100;

    /**
     * Create a new job instance.
     */
    public function __construct(Upload $upload)
    {
        $this->upload = $upload;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Update status to processing
            $this->upload->update([
                'status' => Upload::STATUS_PROCESSING,
                'upload_started_at' => now(),
            ]);

            // Get file path and verify it exists
            $filePath = $this->upload->file_path;
            
            if (!Storage::exists($filePath)) {
                throw new \Exception("File not found: {$filePath}");
            }

            // Read and process CSV file
            $fullPath = Storage::path($filePath);
            $this->processCsvFile($fullPath);

            // Mark as completed
            $this->upload->update([
                'status' => Upload::STATUS_COMPLETED,
                'upload_completed_at' => now(),
            ]);

            Log::info("CSV upload processed successfully", [
                'upload_id' => $this->upload->id,
                'filename' => $this->upload->original_filename,
                'processed_rows' => $this->upload->processed_rows,
                'total_rows' => $this->upload->total_rows,
                'duration' => $this->upload->upload_started_at 
                    ? now()->diffInSeconds($this->upload->upload_started_at) 
                    : null,
            ]);

        } catch (\Throwable $e) {
            // Catch all errors including fatal errors
            $this->handleFailure($e);
            throw $e;
        }
    }

    /**
     * Process the CSV file.
     *
     * @param string $filePath
     * @return void
     */
    protected function processCsvFile(string $filePath): void
    {
        $file = @fopen($filePath, 'r');
        
        if ($file === false) {
            throw new \Exception("Unable to open file: {$filePath}");
        }

        try {
            // Read header row
            $headers = fgetcsv($file);
            
            if ($headers === false || empty($headers)) {
                throw new \Exception("Unable to read CSV headers");
            }

            // Clean headers and remove BOM
            $headers = array_map(function($header) {
                $header = $this->cleanUtf8($header);
                return $this->removeBom($header);
            }, $headers);

            // Validate required columns
            $this->validateHeaders($headers);

            // Count total rows
            $totalRows = 0;
            while (fgetcsv($file) !== false) {
                $totalRows++;
            }

            if ($totalRows === 0) {
                throw new \Exception("CSV file contains no data rows");
            }

            // Update total rows count
            $this->upload->update(['total_rows' => $totalRows]);

            // Reset file pointer to start of data (after headers)
            rewind($file);
            fgetcsv($file); // Skip header row

            // Process rows in chunks
            $chunk = [];
            $processedRows = 0;
            $skippedRows = 0;

            while (($row = fgetcsv($file)) !== false) {
                try {
                    // Clean UTF-8 characters
                    $row = array_map([$this, 'cleanUtf8'], $row);

                    // Map row to associative array
                    $data = array_combine($headers, $row);

                    if ($data === false) {
                        $skippedRows++;
                        Log::warning("Skipping malformed CSV row", [
                            'upload_id' => $this->upload->id,
                            'row_number' => $processedRows + $skippedRows + 1,
                        ]);
                        continue;
                    }

                    // Validate required fields
                    if (empty($data['UNIQUE_KEY'])) {
                        $skippedRows++;
                        Log::warning("Skipping row with empty UNIQUE_KEY", [
                            'upload_id' => $this->upload->id,
                            'row_number' => $processedRows + $skippedRows + 1,
                        ]);
                        continue;
                    }

                    // Add to chunk
                    $chunk[] = $this->mapCsvRowToProduct($data);

                    // Process chunk when it reaches the chunk size
                    if (count($chunk) >= $this->chunkSize) {
                        $this->upsertChunk($chunk);
                        $processedRows += count($chunk);
                        $this->updateProgress($processedRows);
                        $chunk = [];
                    }
                } catch (\Exception $e) {
                    $skippedRows++;
                    Log::warning("Error processing CSV row", [
                        'upload_id' => $this->upload->id,
                        'row_number' => $processedRows + $skippedRows + 1,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Process remaining rows
            if (!empty($chunk)) {
                $this->upsertChunk($chunk);
                $processedRows += count($chunk);
                $this->updateProgress($processedRows);
            }

            // Log if any rows were skipped
            if ($skippedRows > 0) {
                Log::info("CSV processing completed with skipped rows", [
                    'upload_id' => $this->upload->id,
                    'processed_rows' => $processedRows,
                    'skipped_rows' => $skippedRows,
                ]);
            }

        } catch (\Exception $e) {
            throw $e;
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
    }

    /**
     * Validate CSV headers contain all required columns.
     *
     * @param array $headers
     * @return void
     * @throws \Exception
     */
    protected function validateHeaders(array $headers): void
    {
        $missingColumns = array_diff($this->requiredColumns, $headers);

        if (!empty($missingColumns)) {
            throw new \Exception(
                "Missing required CSV columns: " . implode(', ', $missingColumns)
            );
        }
    }

    /**
     * Clean non-UTF-8 characters from string.
     *
     * @param string|null $value
     * @return string
     */
    protected function cleanUtf8(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        // Convert to string if not already
        $value = (string) $value;

        // Decode HTML entities (e.g., &#174; -> ®)
        $cleaned = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Remove any invalid UTF-8 sequences by converting to UTF-8
        $cleaned = mb_convert_encoding($cleaned, 'UTF-8', 'UTF-8');
        
        // Remove control characters except newlines and tabs
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $cleaned);
        
        // Remove any remaining non-printable characters
        $cleaned = preg_replace('/[^\P{C}\n\r\t]/u', '', $cleaned);
        
        // Normalize whitespace (convert multiple spaces to single space)
        $cleaned = preg_replace('/\s+/', ' ', $cleaned);
        
        return trim($cleaned);
    }

    /**
     * Remove BOM (Byte Order Mark) from string.
     *
     * @param string $text
     * @return string
     */
    protected function removeBom(string $text): string
    {
        // Remove UTF-8 BOM
        if (substr($text, 0, 3) === "\xEF\xBB\xBF") {
            $text = substr($text, 3);
        }
        
        // Remove UTF-16 BE BOM
        if (substr($text, 0, 2) === "\xFE\xFF") {
            $text = substr($text, 2);
        }
        
        // Remove UTF-16 LE BOM
        if (substr($text, 0, 2) === "\xFF\xFE") {
            $text = substr($text, 2);
        }
        
        return $text;
    }

    /**
     * Map CSV row data to product attributes.
     *
     * @param array $data
     * @return array
     */
    protected function mapCsvRowToProduct(array $data): array
    {
        return [
            'unique_key' => $this->cleanUtf8($data['UNIQUE_KEY'] ?? ''),
            'product_title' => $this->cleanUtf8($data['PRODUCT_TITLE'] ?? ''),
            'product_description' => !empty($data['PRODUCT_DESCRIPTION']) 
                ? $this->cleanUtf8($data['PRODUCT_DESCRIPTION']) 
                : null,
            'style_number' => !empty($data['STYLE#']) 
                ? $this->cleanUtf8($data['STYLE#']) 
                : null,
            'sanmar_mainframe_color' => !empty($data['SANMAR_MAINFRAME_COLOR']) 
                ? $this->cleanUtf8($data['SANMAR_MAINFRAME_COLOR']) 
                : null,
            'size' => !empty($data['SIZE']) 
                ? $this->cleanUtf8($data['SIZE']) 
                : null,
            'color_name' => !empty($data['COLOR_NAME']) 
                ? $this->cleanUtf8($data['COLOR_NAME']) 
                : null,
            'piece_price' => !empty($data['PIECE_PRICE']) 
                ? (float) str_replace(',', '', $this->cleanUtf8($data['PIECE_PRICE'])) 
                : null,
        ];
    }

    /**
     * Perform UPSERT operation on a chunk of products.
     *
     * @param array $chunk
     * @return void
     */
    protected function upsertChunk(array $chunk): void
    {
        Product::upsertProducts($chunk);
    }

    /**
     * Update upload progress.
     *
     * @param int $processedRows
     * @return void
     */
    protected function updateProgress(int $processedRows): void
    {
        $this->upload->update([
            'processed_rows' => $processedRows,
        ]);
    }

    /**
     * Handle job failure.
     *
     * @param \Exception $exception
     * @return void
     */
    protected function handleFailure(\Exception $exception): void
    {
        // Generate user-friendly error message
        $userMessage = $this->getUserFriendlyErrorMessage($exception);
        
        $this->upload->update([
            'status' => Upload::STATUS_FAILED,
            'upload_completed_at' => now(),
            'error_message' => $userMessage,
        ]);

        Log::error("CSV upload processing failed", [
            'upload_id' => $this->upload->id,
            'filename' => $this->upload->original_filename,
            'error' => $exception->getMessage(),
            'error_type' => get_class($exception),
            'processed_rows' => $this->upload->processed_rows,
            'total_rows' => $this->upload->total_rows,
            'trace' => $exception->getTraceAsString(),
        ]);
    }

    /**
     * Handle a job failure after all retry attempts.
     *
     * @param \Throwable $exception
     * @return void
     */
    public function failed(\Throwable $exception): void
    {
        $this->handleFailure($exception);
        
        Log::critical("CSV upload job failed after all retry attempts", [
            'upload_id' => $this->upload->id,
            'filename' => $this->upload->original_filename,
            'attempts' => $this->attempts(),
            'error' => $exception->getMessage(),
        ]);
    }

    /**
     * Generate a user-friendly error message from exception.
     *
     * @param \Exception $exception
     * @return string
     */
    protected function getUserFriendlyErrorMessage(\Exception $exception): string
    {
        $message = $exception->getMessage();
        
        // Map technical errors to user-friendly messages
        if (str_contains($message, 'File not found')) {
            return 'The uploaded file could not be found. Please try uploading again.';
        }
        
        if (str_contains($message, 'Unable to open file')) {
            return 'The file could not be opened. Please ensure it is a valid CSV file.';
        }
        
        if (str_contains($message, 'Missing required CSV columns')) {
            return $message; // Already user-friendly
        }
        
        if (str_contains($message, 'Unable to read CSV headers')) {
            return 'The CSV file format is invalid. Please check the file and try again.';
        }
        
        if (str_contains($message, 'memory') || str_contains($message, 'Memory')) {
            return 'The file is too large to process. Please try a smaller file.';
        }
        
        if (str_contains($message, 'timeout') || str_contains($message, 'Timeout')) {
            return 'Processing took too long. Please try a smaller file or contact support.';
        }
        
        if (str_contains($message, 'database') || str_contains($message, 'Database')) {
            return 'A database error occurred. Please try again or contact support.';
        }
        
        // Default user-friendly message
        return 'An error occurred while processing your file. Please try again or contact support if the problem persists.';
    }
}
