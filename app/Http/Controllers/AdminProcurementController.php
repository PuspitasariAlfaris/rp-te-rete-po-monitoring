<?php

namespace App\Http\Controllers;

use App\Models\Procurement;
use App\Services\ProcurementService;
use App\Events\ActivityLogged;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AdminProcurementController extends Controller
{
    public function __construct(
        private ProcurementService $procurementService
    ) {}

    /*
    |==========================================================================
    | DASHBOARD
    |==========================================================================
    |
    | Both Admin and Verifier land here. The method delegates to a
    | role-specific builder so each role sees the appropriate data.
    |
    */

    public function index(Request $request): InertiaResponse
    {
        return $request->user()->isVerifier()
            ? $this->verifierDashboard($request)
            : $this->adminDashboard($request);
    }

    /*
    |--------------------------------------------------------------------------
    | Dashboard: Verifier View
    |--------------------------------------------------------------------------
    |
    | The Verifier only sees items with status = Pending.
    | No chart, no stats cards, no month filter — just a clean table
    | with search + Setuju/Tolak actions.
    |
    */

    private function verifierDashboard(Request $request): InertiaResponse
    {
        $query = Procurement::where('status', Procurement::STATUS_PENDING);

        $this->applySearchFilter($query, $request);

        $procurements = $query
            ->orderBy('tanggal_masuk', 'asc')
            ->paginate(15)
            ->withQueryString();

        $totalPending = Procurement::where('status', Procurement::STATUS_PENDING)->count();

        return Inertia::render('Dashboard/Index', [
            'procurements' => $procurements,
            'totalPending' => $totalPending,
            'filters'      => $request->only(['search']),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Dashboard: Admin View
    |--------------------------------------------------------------------------
    |
    | Full dashboard with stats cards, monthly trend chart, month/year
    | filter, search, and complete table with Edit/Hapus actions.
    |
    */

    private function adminDashboard(Request $request): InertiaResponse
    {
        $query = Procurement::query();

        $this->applySearchFilter($query, $request);
        $this->applyMonthFilter($query, $request);
        $this->applyStatusFilter($query);

        $procurements = $query
            ->orderBy('tanggal_masuk', 'asc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Dashboard/Index', [
            'procurements'    => $procurements,
            'totalRP'         => Procurement::where('phase', 'RP')->count(),
            'totalTE'         => Procurement::where('phase', 'TE')->count(),
            'totalRETE'       => Procurement::where('phase', 'RE-TE')->count(),
            'totalPO'         => Procurement::where('phase', 'PO')->count(),
            'availableMonths' => $this->getAvailableMonths(),
            'filters'         => $request->only(['search', 'month_year']),
        ]);
    }

    /*
    |==========================================================================
    | PHASE PAGES (Admin Only — protected by route middleware)
    |==========================================================================
    */

    public function requestPurchasing(Request $request): InertiaResponse
    {
        return $this->phaseIndex($request, 'RP', 'RequestPurchasing/Index', 'totalRP');
    }

    public function technicalEvaluation(Request $request): InertiaResponse
    {
        return $this->phaseIndex($request, 'TE', 'TechnicalEvaluation/Index', 'totalTE');
    }

    public function reTechnicalEvaluation(Request $request): InertiaResponse
    {
        return $this->phaseIndex($request, 'RE-TE', 'ReTechnicalEvaluation/Index', 'totalRETE');
    }

    public function purchaseOrder(Request $request): InertiaResponse
    {
        return $this->phaseIndex($request, 'PO', 'PurchaseOrder/Index', 'totalPO');
    }

    /**
     * Generic phase page builder — DRYs the four near-identical phase pages
     * into a single parameterised method.
     */
    private function phaseIndex(Request $request, string $phase, string $component, string $countKey): InertiaResponse
    {
        $query = Procurement::where('phase', $phase);

        $this->applySearchFilter($query, $request);
        $this->applyMonthFilter($query, $request);
        $this->applyStatusFilter($query);

        $procurements = $query
            ->orderBy('tanggal_masuk', 'asc')
            ->paginate(15)
            ->withQueryString();

        $availableMonths = $this->getAvailableMonths($phase);
        $total = Procurement::where('phase', $phase)->count();

        return Inertia::render($component, [
            'procurements'    => $procurements,
            $countKey         => $total,
            'availableMonths' => $availableMonths,
            'filters'         => $request->only(['search', 'month_year']),
        ]);
    }

    /*
    |==========================================================================
    | CREATE / STORE (Admin Only)
    |==========================================================================
    */

    public function create(): InertiaResponse
    {
        return Inertia::render('Dashboard/Create');
    }

    public function store(Request $request)
    {
        $request->validate($this->procurementValidationRules());

        $data = $request->all();
        $data['tanggal_masuk'] = $this->resolveTanggalMasuk($request);

        $procurement = Procurement::create($data);

        event(new ActivityLogged(
            "Data pengadaan baru dengan kode {$procurement->rp_number} berhasil dibuat."
        ));

        return redirect()->route('dashboard')
            ->with('success', 'Data procurement berhasil ditambahkan!');
    }

    /*
    |==========================================================================
    | UPDATE (Admin Only)
    |==========================================================================
    */

    public function update(Request $request, $id)
    {
        $procurement = Procurement::findOrFail($id);

        $rules = $this->procurementValidationRules($id);
        $request->validate($rules);

        $data = $request->all();
        $data['tanggal_masuk'] = $this->resolveTanggalMasuk($request);

        $procurement->update($data);

        event(new ActivityLogged(
            "Data pengadaan dengan kode {$procurement->rp_number} berhasil diperbarui."
        ));

        return redirect()->route('dashboard')
            ->with('success', 'Data procurement berhasil diperbarui!');
    }

    /*
    |==========================================================================
    | DELETE (Admin Only)
    |==========================================================================
    */

    public function destroy($id)
    {
        $procurement = Procurement::findOrFail($id);
        $rpNumber    = $procurement->rp_number;
        $procurement->delete();

        event(new ActivityLogged(
            "Data pengadaan dengan kode {$rpNumber} telah dihapus dari sistem."
        ));

        return redirect()->route('dashboard')
            ->with('success', 'Data procurement berhasil dihapus!');
    }

    /*
    |==========================================================================
    | VERIFIER: STATUS ACTIONS (Admin + Verifier)
    |==========================================================================
    */

    /**
     * Approve a Pending procurement's status → Disetujui.
     */
    public function approveStatus($id)
    {
        $procurement = Procurement::where('status', Procurement::STATUS_PENDING)
            ->findOrFail($id);

        $this->procurementService->approveStatus($procurement);

        return redirect()->back()
            ->with('success', 'Status pengadaan berhasil disetujui!');
    }

    /**
     * Reject a Pending procurement's status → Tidak Disetujui.
     */
    public function rejectStatus($id)
    {
        $procurement = Procurement::where('status', Procurement::STATUS_PENDING)
            ->findOrFail($id);

        $this->procurementService->rejectStatus($procurement);

        return redirect()->back()
            ->with('success', 'Status pengadaan berhasil ditolak!');
    }

    /*
    |==========================================================================
    | ADMIN: PHASE TRANSITIONS
    |==========================================================================
    */

    public function approvePhase(Request $request, $id)
    {
        $procurement = Procurement::findOrFail($id);
        $target      = $request->input('target', 'RE-TE');

        $this->procurementService->advancePhase($procurement, $target);

        return redirect()->back()
            ->with('success', 'Fase berhasil disetujui (Approved)!');
    }

    public function rejectPhase(Request $request, $id)
    {
        $procurement = Procurement::findOrFail($id);

        $this->procurementService->regressPhase($procurement);

        return redirect()->back()
            ->with('success', 'Fase berhasil ditolak (Rejected)!');
    }

    /*
    |==========================================================================
    | PRIVATE HELPERS: Query Scopes
    |==========================================================================
    |
    | Small, single-responsibility methods that mutate an Eloquent Builder.
    | They are called by the dashboard / phase page builders above.
    |
    */

    /**
     * Apply free-text search across key columns.
     */
    private function applySearchFilter(Builder $query, Request $request): void
    {
        if (!$request->filled('search')) {
            return;
        }

        $term = $request->search;
        $query->where(function (Builder $q) use ($term) {
            $q->where('rp_number', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%")
              ->orWhere('vendor', 'like', "%{$term}%")
              ->orWhere('requester_name', 'like', "%{$term}%")
              ->orWhere('department', 'like', "%{$term}%")
              ->orWhere('status', 'like', "%{$term}%")
              ->orWhere('phase', 'like', "%{$term}%");
        });
    }

    /**
     * Apply month/year filter (format: "YYYY-MM").
     */
    private function applyMonthFilter(Builder $query, Request $request): void
    {
        if ($request->filled('month_year')) {
            $query->whereRaw("DATE_FORMAT(tanggal_masuk, '%Y-%m') = ?", [$request->month_year]);
        }
    }

    /**
     * Limit to rows with valid procurement statuses.
     */
    private function applyStatusFilter(Builder $query): void
    {
        $query->whereIn('status', [
            'Pending', 'Disetujui', 'Tidak Disetujui',
            'RP', 'TE', 'RE-TE', 'PO',
        ]);
    }

    /*
    |==========================================================================
    | PRIVATE HELPERS: Data Aggregation
    |==========================================================================
    */

    /**
     * Get distinct month/year values for filter dropdown.
     *
     * @param  string|null  $phase  Optionally scope to a single phase.
     */
    private function getAvailableMonths(?string $phase = null): array
    {
        $query = Procurement::whereNotNull('tanggal_masuk');

        if ($phase) {
            $query->where('phase', $phase);
        }

        return $query
            ->orderBy('tanggal_masuk', 'desc')
            ->pluck('tanggal_masuk')
            ->map(fn ($date) => [
                'value' => \Carbon\Carbon::parse($date)->format('Y-m'),
                'label' => \Carbon\Carbon::parse($date)->translatedFormat('F Y'),
            ])
            ->unique('value')
            ->values()
            ->toArray();
    }

    /*
    |==========================================================================
    | PRIVATE HELPERS: Validation & Date Parsing
    |==========================================================================
    */

    /**
     * Shared validation rules for store / update.
     *
     * @param  int|null  $excludeId  Pass current record ID for unique-except rule on update.
     */
    private function procurementValidationRules(?int $id = null): array
    {
        $uniqueRule = $id
            ? "unique:procurements,rp_number,{$id}"
            : 'unique:procurements,rp_number';

        return [
            'rp_number'                          => "required|string|max:255|{$uniqueRule}",
            'description'                        => 'required|string',
            'date_created'                       => 'required|string',
            'status'                             => 'required|in:Pending,Disetujui,Tidak Disetujui',
            'phase'                              => 'required|in:RP,TE,RE-TE,PO',
            'requester_name'                     => 'nullable|string|max:255',
            'department'                         => 'nullable|string|max:255',
            'send_for_approval_general_director' => 'nullable|string|max:255',
            'buyer'                              => 'nullable|string|max:255',
            'te_in'                              => 'nullable|date',
            'te_out'                             => 'nullable|date',
            're_te'                              => 'nullable|date',
            'po'                                 => 'nullable|string|max:255',
            'vendor'                             => 'nullable|string|max:255',
            'delivery'                           => 'nullable|date',
            'so'                                 => 'nullable|string|max:255',
            'qc'                                 => 'nullable|string|max:255',
            'rr'                                 => 'nullable|string|max:255',
        ];
    }

    /**
     * Parse `date_created` into a Y-m-d string for the `tanggal_masuk` column.
     */
    private function resolveTanggalMasuk(Request $request): ?string
    {
        if (!$request->filled('date_created')) {
            return null;
        }

        $parsed = Procurement::parseDateString($request->date_created);

        return $parsed?->format('Y-m-d');
    }
}
