<?php

namespace App\Http\Controllers;

use App\Data\AksaraData;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class ScanController extends Controller
{
    /**
     * Mengecek status layanan Python Flask dan ketersediaan model CNN.
     */
    public function status(): JsonResponse
    {
        $healthUrl = config('aksarascan.flask_health_url');

        try {
            $response = Http::timeout(3)->get($healthUrl);
            $body = $response->json() ?? [];

            if ($response->successful() && ($body['model_loaded'] ?? false)) {
                return response()->json([
                    'status' => 'ready',
                    'model_loaded' => true,
                    'num_classes' => $body['num_classes'] ?? 20,
                    'input_size' => $body['input_size'] ?? [100, 100, 1],
                    'confidence_threshold' => $body['confidence_threshold'] ?? null,
                    'message' => 'Model CNN Aksara Lampung aktif dan siap digunakan.',
                ]);
            }

            return response()->json([
                'status' => $body['status'] ?? 'model_unavailable',
                'model_loaded' => false,
                'message' => $body['message'] ?? 'Model pengenalan belum tersedia. Silakan lakukan konfigurasi model terlebih dahulu.',
            ], 503);
        } catch (ConnectionException $e) {
            return response()->json([
                'status' => 'service_unavailable',
                'model_loaded' => false,
                'message' => 'Layanan pengenalan sedang tidak tersedia. Pastikan server API Python Flask sedang berjalan.',
            ], 503);
        }
    }

    /**
     * Menerima gambar dari frontend, memvalidasi, lalu mengirim ke Flask API
     * untuk preprocessing OpenCV dan inferensi model CNN.
     */
    public function predict(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'image.required' => 'Silakan unggah atau ambil gambar terlebih dahulu.',
            'image.file' => 'Berkas gambar tidak valid.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 5 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()->first('image'),
            ], 422);
        }

        $file = $request->file('image');
        $flaskUrl = config('aksarascan.flask_api_url');
        $timeoutSec = max(5, (int) ceil(config('aksarascan.api_timeout_ms', 20000) / 1000));

        try {
            $response = Http::timeout($timeoutSec)
                ->attach(
                    'image',
                    file_get_contents($file->getRealPath()),
                    $file->getClientOriginalName() ?: 'capture.jpg'
                )
                ->post($flaskUrl);
        } catch (ConnectionException $e) {
            return response()->json([
                'status' => 'service_unavailable',
                'predicted_class' => null,
                'predicted_label' => null,
                'confidence' => 0,
                'probabilities' => [],
                'message' => 'Layanan pengenalan sedang tidak tersedia. Pastikan server API Python Flask sedang berjalan.',
            ], 503);
        }

        $payload = $response->json();
        if (!is_array($payload)) {
            return response()->json([
                'status' => 'invalid_response',
                'predicted_class' => null,
                'predicted_label' => null,
                'confidence' => 0,
                'probabilities' => [],
                'message' => 'Layanan pengenalan memberikan respons yang tidak valid.',
            ], 502);
        }

        // Teruskan status error / kualitas gambar / model belum tersedia dengan jujur
        if ($response->status() === 503 || ($payload['status'] ?? '') === 'model_unavailable') {
            return response()->json([
                'status' => 'model_unavailable',
                'predicted_class' => null,
                'predicted_label' => null,
                'confidence' => 0,
                'probabilities' => [],
                'message' => $payload['message'] ?? 'Model pengenalan belum tersedia. Silakan lakukan konfigurasi model terlebih dahulu.',
            ], 503);
        }

        if ($response->status() >= 400) {
            return response()->json($payload, $response->status());
        }

        // Lengkapi hasil model dengan informasi cara membaca dari AksaraData yang sudah diverifikasi
        $character = AksaraData::findBySlug($payload['predicted_class'] ?? null);

        return response()->json([
            'status' => $payload['status'] ?? 'success',
            'predicted_class' => $payload['predicted_class'] ?? null,
            'predicted_label' => $payload['predicted_label'] ?? ($character['name'] ?? null),
            'confidence' => $payload['confidence'] ?? 0,
            'confidence_threshold' => $payload['confidence_threshold'] ?? null,
            'probabilities' => $payload['probabilities'] ?? [],
            'message' => $payload['message'] ?? '',
            'character' => $character,
            'debug' => $payload['debug'] ?? null,
        ], 200);
    }
}
