<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CropTemplate;

class CropTemplateController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => CropTemplate::query()
                ->orderBy('name')
                ->get(['id', 'name', 'crop_establishment', 'schedule', 'current_version']),
        ]);
    }
}
