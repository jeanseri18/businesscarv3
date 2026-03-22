<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Country;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function index(Request $request)
    {
        $query = Country::query();
        if ($request->boolean('active')) {
            $query->active();
        }
        if ($request->filled('currency')) {
            $query->byCurrency($request->string('currency'));
        }
        return response()->json($query->paginate($request->integer('per_page', 25)));
    }
}
