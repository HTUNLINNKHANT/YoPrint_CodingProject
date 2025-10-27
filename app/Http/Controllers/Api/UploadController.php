<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Http\Resources\UploadResource;
use App\Models\Product;
use App\Models\Upload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class UploadController extends Controller
{
    /**
     * Get list of all uploads with their status and progress.
     */
    public function index(): AnonymousResourceCollection
    {
        try {
            $uploads = Upload::orderBy('created_at', 'desc')->get();
            
            return UploadResource::collection($uploads);
        } catch (\Exception $e) {
            Log::error('Failed to fetch uploads list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            // Return empty collection with error logged
            return UploadResource::collection(collect([]));
        }
    }

    /**
     * Get a specific upload by ID with status and progress.
     */
    public function show(Upload $upload): JsonResponse|UploadResource
    {
        try {
            return new UploadResource($upload);
        } catch (\Exception $e) {
            Log::error('Failed to fetch upload details', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'Unable to retrieve upload details. Please try again.',
                'error' => 'FETCH_ERROR',
            ], 500);
        }
    }

    /**
     * Get the status and progress of a specific upload.
     */
    public function status(Upload $upload): JsonResponse
    {
        try {
            return response()->json([
                'id' => $upload->id,
                'status' => $upload->status,
                'processed_rows' => $upload->processed_rows,
                'total_rows' => $upload->total_rows,
                'progress_percentage' => $upload->total_rows > 0 
                    ? round(($upload->processed_rows / $upload->total_rows) * 100, 2) 
                    : 0,
                'error_message' => $upload->error_message,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch upload status', [
                'upload_id' => $upload->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'Unable to retrieve upload status. Please try again.',
                'error' => 'STATUS_FETCH_ERROR',
            ], 500);
        }
    }

    /**
     * Get all products.
     */
    public function products(Request $request): AnonymousResourceCollection|JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 50);
            
            // Validate per_page parameter
            if ($perPage < 1 || $perPage > 100) {
                return response()->json([
                    'message' => 'The per_page parameter must be between 1 and 100.',
                    'error' => 'INVALID_PARAMETER',
                ], 422);
            }
            
            $products = Product::orderBy('created_at', 'desc')->paginate($perPage);
            
            return ProductResource::collection($products);
        } catch (\Exception $e) {
            Log::error('Failed to fetch products list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'message' => 'Unable to retrieve products. Please try again.',
                'error' => 'FETCH_ERROR',
            ], 500);
        }
    }

    /**
     * Get a specific product by ID.
     */
    public function product(Product $product): ProductResource|JsonResponse
    {
        try {
            return new ProductResource($product);
        } catch (\Exception $e) {
            Log::error('Failed to fetch product details', [
                'product_id' => $product->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'Unable to retrieve product details. Please try again.',
                'error' => 'FETCH_ERROR',
            ], 500);
        }
    }

    /**
     * Search products by unique key.
     */
    public function searchByUniqueKey(Request $request): JsonResponse
    {
        try {
            $uniqueKey = $request->input('unique_key');
            
            if (!$uniqueKey) {
                return response()->json([
                    'message' => 'The unique_key parameter is required.',
                    'error' => 'MISSING_PARAMETER',
                ], 422);
            }

            $product = Product::where('unique_key', $uniqueKey)->first();
            
            if (!$product) {
                return response()->json([
                    'message' => 'Product not found.',
                    'error' => 'NOT_FOUND',
                ], 404);
            }

            return response()->json([
                'data' => new ProductResource($product),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to search product by unique key', [
                'unique_key' => $request->input('unique_key'),
                'error' => $e->getMessage(),
            ]);
            
            return response()->json([
                'message' => 'Unable to search for product. Please try again.',
                'error' => 'SEARCH_ERROR',
            ], 500);
        }
    }
}
