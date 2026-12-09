<?php

namespace App\Http\Controllers;

use App\Http\Requests\GetTerminsRequest;
use App\Models\Termin;
use App\Services\D1ProjectServiceClient;
use App\Services\D1ServiceUnavailableException;
use Illuminate\Http\JsonResponse;

class TerminController extends Controller
{
    /**
     * API-K02-02: Menampilkan daftar termin siap ditagih beserta status PO dari D-1.
     */
    public function index(GetTerminsRequest $request, D1ProjectServiceClient $d1Client): JsonResponse
    {
        $status = $request->query('status', 'SIAP_DITAGIH');
        $projectId = $request->query('projectId');
        $page = (int) $request->query('page', 1);
        $pageSize = (int) $request->query('pageSize', 20);

        // Jika filter projectId spesifik dikirimkan, validasi keberadaan proyek di Modul D-1
        if (!empty($projectId)) {
            try {
                $project = $d1Client->getProject($projectId);
                if ($project === null) {
                    return response()->json([
                        'status' => 'error',
                        'code' => 'PROJECT_NOT_FOUND',
                        'message' => "Proyek dengan ID '{$projectId}' tidak ditemukan di modul D-1",
                    ], 404);
                }
            } catch (D1ServiceUnavailableException $e) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'DEPENDENCY_UNAVAILABLE',
                    'message' => 'Layanan eksternal D-1 tidak dapat dihubungi saat memvalidasi proyek',
                ], 503);
            }
        }

        // Query termin dengan relasi kontrak
        $query = Termin::with('contract')->orderBy('termin_number', 'asc');

        if (!empty($status)) {
            $query->where('status', $status);
        }

        if (!empty($projectId)) {
            $query->whereHas('contract', function ($q) use ($projectId) {
                $q->where('project_id', $projectId);
            });
        }

        $totalItems = $query->count();
        $termins = $query->skip(($page - 1) * $pageSize)->take($pageSize)->get();

        // Resolve current D-1 data once per project on each request so refreshes
        // reflect changes made in the upstream project service.
        $projectCache = [];
        foreach ($termins as $termin) {
            $pId = $termin->contract->project_id ?? null;
            if (!$pId || array_key_exists($pId, $projectCache)) {
                continue;
            }

            try {
                $projectCache[$pId] = $d1Client->getProject($pId);
            } catch (D1ServiceUnavailableException $e) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'DEPENDENCY_UNAVAILABLE',
                    'message' => 'Layanan eksternal D-1 tidak dapat dihubungi saat memuat status proyek',
                ], 503);
            }
        }

        $items = $termins->map(function ($termin) use ($projectCache) {
            $pId = $termin->contract->project_id ?? null;
            $project = $pId ? ($projectCache[$pId] ?? null) : null;
            return [
                'terminId' => $termin->termin_id,
                'terminNumber' => (int) $termin->termin_number,
                'terminValue' => number_format((float) $termin->termin_value, 2, '.', ''),
                'dueDate' => $termin->due_date ? $termin->due_date->format('Y-m-d') : null,
                'status' => $termin->status,
                'contractId' => $termin->contract_id,
                'contractNumber' => $termin->contract->contract_number ?? '',
                'projectId' => $pId,
                'canonicalCode' => $project['canonicalCode'] ?? null,
                'clientId' => $project['clientId'] ?? null,
                'clientName' => $project['clientName'] ?? null,
                'projectStatus' => $project['status'] ?? null,
                'poReceived' => $project['poReceived'] ?? null,
                'poStatus' => $project['poStatus'] ?? null,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar termin siap ditagih berhasil dimuat',
            'data' => [
                'items' => $items,
                'page' => $page,
                'pageSize' => $pageSize,
                'totalItems' => $totalItems,
            ],
        ], 200);
    }
}
