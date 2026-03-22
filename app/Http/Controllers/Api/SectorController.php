<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sector;
use Illuminate\Http\Request;

class SectorController extends Controller
{
    public function index(Request $request)
    {
        $query = Sector::query();
        if ($request->boolean('active')) {
            $query->active();
        }
        if ($request->filled('type')) {
            $query->byType($request->string('type'));
        }
        return response()->json($query->paginate($request->integer('per_page', 25)));
    }
}
