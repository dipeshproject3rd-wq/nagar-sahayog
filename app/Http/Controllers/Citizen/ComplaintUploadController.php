<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreComplaintUploadRequest;
use App\Services\Photos\PhotoProcessor;
use Illuminate\Http\JsonResponse;

class ComplaintUploadController extends Controller
{
    /** Receives the photo by AJAX and returns a token plus any GPS found in the photo. */
    public function store(StoreComplaintUploadRequest $request, PhotoProcessor $photos): JsonResponse
    {
        $upload = $photos->stage($request->file('photo'), $request->user());

        return response()->json([
            'token' => $upload['token'],
            'exif' => $upload['exif_latitude'] !== null
                ? ['latitude' => $upload['exif_latitude'], 'longitude' => $upload['exif_longitude']]
                : null,
        ], 201);
    }
}
