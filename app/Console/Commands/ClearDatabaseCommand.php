<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Upload;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClearDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:clear 
                            {--products : Clear only products table}
                            {--uploads : Clear only uploads table}
                            {--files : Also delete uploaded CSV files}
                            {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear data from products and uploads tables';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $clearProducts = $this->option('products');
        $clearUploads = $this->option('uploads');
        $deleteFiles = $this->option('files');
        $force = $this->option('force');

        // If no specific option is set, clear both
        if (!$clearProducts && !$clearUploads) {
            $clearProducts = true;
            $clearUploads = true;
        }

        // Show what will be cleared
        $this->info('The following data will be cleared:');
        if ($clearProducts) {
            $productCount = Product::count();
            $this->line("  - Products table: {$productCount} records");
        }
        if ($clearUploads) {
            $uploadCount = Upload::count();
            $this->line("  - Uploads table: {$uploadCount} records");
            if ($deleteFiles) {
                $this->line("  - Uploaded CSV files will be deleted");
            }
        }

        // Confirm action
        if (!$force) {
            if (!$this->confirm('Are you sure you want to proceed?', false)) {
                $this->info('Operation cancelled.');
                return 0;
            }
        }

        $this->newLine();
        $this->info('Clearing data...');

        try {
            DB::beginTransaction();

            // Clear products
            if ($clearProducts) {
                $deletedProducts = Product::count();
                Product::truncate();
                $this->info("✓ Cleared {$deletedProducts} products");
            }

            // Clear uploads
            if ($clearUploads) {
                $deletedUploads = Upload::count();
                
                // Delete files if requested
                if ($deleteFiles) {
                    $uploads = Upload::all();
                    $deletedFiles = 0;
                    
                    foreach ($uploads as $upload) {
                        if (Storage::exists($upload->file_path)) {
                            Storage::delete($upload->file_path);
                            $deletedFiles++;
                        }
                    }
                    
                    $this->info("✓ Deleted {$deletedFiles} CSV files");
                }
                
                Upload::truncate();
                $this->info("✓ Cleared {$deletedUploads} upload records");
            }

            DB::commit();

            $this->newLine();
            $this->info('✓ Database cleared successfully!');

            return 0;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Failed to clear database: ' . $e->getMessage());
            return 1;
        }
    }
}
