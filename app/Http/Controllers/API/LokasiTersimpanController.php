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
            'place_id' => ['nullable', ...GooglePlacesController::PLACE_ID_RULES],
            'lat' => 'required_without:place_id|required_with:lng|nullable|numeric|between:-90,90',
            'lng' => 'required_without:place_id|required_with:lat|nullable|numeric|between:-180,180',
        ]);

        $owner = ['user_id' => $request->user()->id];
        $coordinates = isset($data['lat'], $data['lng']) ? [
            'lat' => round((float) $data['lat'], 7),
            'lng' => round((float) $data['lng'], 7),
        ] : [];

        // A bookmark can point to a previously saved map pin without a Google ID.
        if ($coordinates && isset($data['place_id'])) {
            $existing = LokasiTersimpan::where($owner + $coordinates)->first();
            if ($existing) {
                return response()->json(['success' => true, 'data' => $existing]);
            }
        }

        $identity = isset($data['place_id']) ? ['place_id' => $data['place_id']] : $coordinates;
        $place = LokasiTersimpan::firstOrCreate($owner + $identity, [
            'name' => $data['name'],
            'address' => $data['address'],
            ...$coordinates,
        ]);

        return response()->json(['success' => true, 'data' => $place], $place->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, int $id): Response
    {
        LokasiTersimpan::where('user_id', $request->user()->id)->findOrFail($id)->delete();

        return response()->noContent();
    }
}
