<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UploadController extends Controller
{
    public function uploadvideo(Request $request)
    {
        try {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName(); // Get original filename with extension
            $tempPath = storage_path('app/uploads/' . $originalName . '.part');

            // Ensure the temporary directory exists
            if (!file_exists(storage_path('app/uploads'))) {
                mkdir(storage_path('app/uploads'), 0777, true);
            }

            // Append chunk data
            File::append($tempPath, $file->get());

            // Check if this is the last chunk
            if ($request->has('is_last') && $request->boolean('is_last')) {
                $finalName = str_replace(' ', '_', $originalName); // Keep the original name
                $finalName = preg_replace('/\.part$/', '', $finalName); // Remove .part extension
                $finalPath = storage_path("app/public/uploads/" . $finalName);

                // Ensure the final storage directory exists
                if (!file_exists(storage_path('app/public/uploads'))) {
                    mkdir(storage_path('app/public/uploads'), 0777, true);
                }

                // Move the final file
                rename($tempPath, $finalPath);

                return response()->json([
                    'status' => 'final',
                    'data' => asset("storage/uploads/" . $finalName) // Public URL
                ]);
            }

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            Log::error($e);
            return response()->json(['error' => $e->getMessage()], 403);
        }
    }
}
