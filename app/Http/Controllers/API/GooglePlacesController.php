<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class GooglePlacesController extends Controller
{
    public const PLACE_ID_RULES = ['string', 'max:1024', 'regex:~^[A-Za-z0-9_+/-]+={0,2}$~D'];

    public function search(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|min:3|max:200']);
        $key = config('services.google_places.key');
        try {
            $response = Http::timeout(10)->withHeaders(['X-Goog-Api-Key' => $key])
                ->post('https://places.googleapis.com/v1/places:autocomplete', [
                    'input' => $data['q'], 'languageCode' => 'id',
                    'includedRegionCodes' => ['id'],
                    'locationBias' => ['circle' => ['center' => ['latitude' => -6.9175, 'longitude' => 107.6191], 'radius' => 30000.0]],
                ]);
            if ($response->successful()) {
                return response()->json(['success' => true, 'data' => collect($response->json('suggestions', []))->pluck('placePrediction')->filter()->map(fn ($p) => [
                    'place_id' => $p['placeId'],
                    'name' => data_get($p, 'structuredFormat.mainText.text'),
                    'address' => data_get($p, 'text.text'),
                ])->values()]);
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {}
        return response()->json(['success' => false, 'message' => 'Layanan pencarian lokasi tidak tersedia.'], 503);
    }

    public function detail(Request $request)
    {
        $data = $request->validate(['place_id' => ['required', ...self::PLACE_ID_RULES]]);
        try {
            $response = Http::timeout(10)->withHeaders([
                'X-Goog-Api-Key' => config('services.google_places.key'),
                'X-Goog-FieldMask' => 'id,displayName,formattedAddress,location',
            ])->get('https://places.googleapis.com/v1/places/'.rawurlencode($data['place_id']), ['languageCode' => 'id']);
            if ($response->successful() && $response->json('location')) {
                return response()->json(['success' => true, 'data' => [
                    'place_id' => $response->json('id'),
                    'name' => $response->json('displayName.text'),
                    'address' => $response->json('formattedAddress'),
                    'lat' => $response->json('location.latitude'),
                    'lng' => $response->json('location.longitude'),
                ]]);
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {}
        return response()->json(['success' => false, 'message' => 'Detail lokasi tidak tersedia.'], 503);
    }

    public function reverse(Request $request)
    {
        $data = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);
        $lat = (float) $data['lat'];
        $lng = (float) $data['lng'];
        $result = ['lat' => $lat, 'lng' => $lng, 'name' => null, 'address' => null];
        try {
            $response = Http::timeout(10)->withHeaders([
                'X-Goog-Api-Key' => config('services.google_places.key'),
                'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location',
            ])->post('https://places.googleapis.com/v1/places:searchNearby', [
                'maxResultCount' => 3,
                'rankPreference' => 'DISTANCE',
                'languageCode' => 'id',
                'locationRestriction' => ['circle' => [
                    'center' => ['latitude' => $lat, 'longitude' => $lng],
                    'radius' => 30.0,
                ]],
            ]);
            if ($response->successful()) {
                $place = collect($response->json('places', []))->first(fn ($p) => !empty(data_get($p, 'displayName.text')));
                if ($place) {
                    $result['name'] = 'Sekitar '.data_get($place, 'displayName.text');
                    $result['address'] = data_get($place, 'formattedAddress');
                }
                return response()->json(['success' => true, 'data' => $result]);
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {}
        return response()->json(['success' => false, 'message' => 'Nama lokasi tidak tersedia.'], 503);
    }
}
