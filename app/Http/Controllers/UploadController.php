<?php

namespace App\Http\Controllers;

use App\Services\CsvUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UploadController extends Controller
{
    /**
     * The CSV upload service instance.
     *
     * @var CsvUploadService
     */
    protected $csvUploadService;

    /**
     * Create a new controller instance.
     *
     * @param CsvUploadService $csvUploadService
     */
    public function __construct(CsvUploadService $csvUploadService)
    {
        $this->csvUploadService = $csvUploadService;
    }

    /**
     * Display the upload interface with list of recent uploads.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        try {
            $uploads = $this->csvUploadService->getAllUploads();

            return view('uploads.index', [
                'uploads' => $uploads,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to load uploads: ' . $e->getMessage());

            return view('uploads.index', [
                'uploads' => collect([]),
                'error' => 'Failed to load uploads. Please try again.',
            ]);
        }
    }

    /**
     * Handle CSV file upload.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Validate the request
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:51200', // 50MB max
        ], [
            'csv_file.required' => 'Please select a CSV file to upload.',
            'csv_file.file' => 'The uploaded file is invalid.',
            'csv_file.mimes' => 'Only CSV files are allowed.',
            'csv_file.max' => 'File size must not exceed 50MB.',
        ]);

        try {
            $file = $request->file('csv_file');

            // Handle the upload through the service
            $upload = $this->csvUploadService->handleUpload($file);

            return redirect()
                ->route('uploads.index')
                ->with('success', "File '{$upload->original_filename}' uploaded successfully and is being processed.");
        } catch (\Exception $e) {
            Log::error('CSV upload failed: ' . $e->getMessage(), [
                'file' => $request->file('csv_file')?->getClientOriginalName(),
            ]);

            return redirect()
                ->route('uploads.index')
                ->with('error', 'Upload failed: ' . $e->getMessage());
        }
    }
}
