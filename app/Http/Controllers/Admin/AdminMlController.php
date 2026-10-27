<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Admin ML settings — shows the active champion models and labelled
 * ticket counts, and triggers retraining on the Python service
 * (POST /retrain runs in the background there and returns a job_id).
 */
class AdminMlController extends Controller
{
    private string $ragUrl;

    public function __construct()
    {
        $this->ragUrl = rtrim(
            env('RAG_SERVICE_URL', 'http://127.0.0.1:8001'), '/');
    }

    public function index()
    {
        $mlStatus = $this->fetchJson('/retrain/status');
        $health   = $this->fetchJson('/predict/health');

        // Resume polling after a page refresh if a retrain is still
        // running (the flashed job_id only survives one request).
        $activeJobId = session('job_id');
        if (!$activeJobId && ($mlStatus['status'] ?? null) === 'running') {
            $activeJobId = collect($mlStatus['recent_jobs'] ?? [])
                ->last()['job_id'] ?? null;
        }

        $openCount = Ticket::where('status', 'open')->count();

        return view('admin.ml-settings.index', compact(
            'mlStatus', 'health', 'activeJobId', 'openCount'));
    }

    public function retrain()
    {
        try {
            $response = Http::timeout(30)->post($this->ragUrl . '/retrain');
        } catch (\Exception $e) {
            Log::error('Retrain request failed: ' . $e->getMessage());
            return back()->with('error',
                'Layanan pelatihan AI tidak tersedia. Apakah server Python sedang berjalan?');
        }

        $data   = $response->json() ?? [];
        $status = $data['status'] ?? null;

        if (!$response->successful() || $status === 'error') {
            return back()->with('error',
                'Gagal memulai pelatihan ulang: ' . ($data['error'] ?? $response->body()));
        }

        if ($status === 'already_running') {
            return back()->with('warning', 'Pelatihan ulang sedang berjalan.');
        }

        $jobId = $data['job_id'] ?? null;
        AuditLog::log('ml.retrain_started', null, [], ['job_id' => $jobId]);
        // Other admins (the one who clicked is skipped)
        NotificationService::onRetrainTriggered(NotificationService::labelledTicketCount(), 'manual');

        return back()->with([
            'success' => 'Pelatihan ulang dimulai di latar belakang.',
            'job_id'  => $jobId,
        ]);
    }

    public function status(Request $request)
    {
        $jobId = $request->query('job_id');
        if (!is_string($jobId) || !preg_match('/^[a-zA-Z0-9-]{1,36}$/', $jobId)) {
            return response()->json(['error' => 'ID proses tidak valid'], 400);
        }

        $data = $this->fetchJson('/retrain/job/' . $jobId);
        if ($data === null) {
            return response()->json(['error' => 'Layanan AI tidak tersedia'], 502);
        }
        return response()->json($data);
    }

    /** GET a Python endpoint; null if unreachable or non-2xx. */
    private function fetchJson(string $path): ?array
    {
        try {
            $response = Http::timeout(10)->get($this->ragUrl . $path);
            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            Log::warning("ML service {$path} failed: " . $e->getMessage());
            return null;
        }
    }
}
