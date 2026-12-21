<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\LokasiTersimpan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LokasiTersimpanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => LokasiTersimpan::where('user_id', $request->user()->id)->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:1000',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        // Repeated taps must preserve the user's custom label.
        $place = LokasiTersimpan::firstOrCreate([
            'user_id' => $request->user()->id,
            'lat' => round((float) $data['lat'], 7),
            'lng' => round((float) $data['lng'], 7),
        ], [
            'name' => $data['name'],
            'address' => $data['address'],
        ]);

        return response()->json(['success' => true, 'data' => $place], $place->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, int $id): Response
    {
        LokasiTersimpan::where('user_id', $request->user()->id)->findOrFail($id)->delete();

        return response()->noContent();
    }
}
