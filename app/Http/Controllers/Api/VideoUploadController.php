<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller; // Impor base controller
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class VideoUploadController extends Controller
{
    public function upload(Request $request)
    {
        // Validasi file
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:mp4,mov,avi,mkv|max:51200', // Max 50MB
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }

        $file = $request->file('file');

        // Simpan file dan dapatkan path
        $path = Video::storeVideoFile($file);

        // Kembalikan path dalam JSON
        return response()->json(['path' => $path], 200);
    }
}