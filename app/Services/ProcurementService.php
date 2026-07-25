<?php

namespace App\Services;

use App\Models\Procurement;
use App\Events\ActivityLogged;
use Illuminate\Support\Facades\DB;

class ProcurementService
{
    /*
    |--------------------------------------------------------------------------
    | PUBLIC TICKET CREATION
    |--------------------------------------------------------------------------
    */

    /**
     * Create a new procurement ticket from the public (guest) form.
     *
     * Wraps rp_number generation and record creation in a single
     * transaction so the pessimistic lock in generateRpNumber()
     * prevents duplicate sequence numbers under concurrent requests.
     */
    public function createPublicTicket(
        string $requesterName,
        string $department,
        string $description
    ): Procurement {
        return DB::transaction(function () use ($requesterName, $department, $description) {
            $rpNumber = $this->generateRpNumber();
            $today    = now()->format('Y-m-d');

            $procurement = Procurement::create([
                'requester_name' => $requesterName,
                'department'     => $department,
                'description'    => $description,
                'rp_number'      => $rpNumber,
                'date_created'   => $today,
                'tanggal_masuk'  => $today,
                'status'         => Procurement::STATUS_PENDING,
                'phase'          => Procurement::PHASE_RP,
            ]);

            event(new ActivityLogged(
                "Tiket pengadaan baru {$rpNumber} dibuat oleh {$requesterName} ({$department})."
            ));

            return $procurement;
        });
    }

    /**
     * Generate a unique rp_number with format REQ-YYYYMMDD-XXXX.
     *
     * MUST be called inside a DB::transaction() — the lockForUpdate()
     * serialises concurrent callers so two requests arriving at the
     * same millisecond will never receive the same sequence number.
     */
    public function generateRpNumber(): string
    {
        $today  = now()->format('Ymd');
        $prefix = "REQ-{$today}-";

        $latest = Procurement::where('rp_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByRaw("CAST(SUBSTRING(rp_number, -4) AS UNSIGNED) DESC")
            ->value('rp_number');

        $nextSequence = $latest
            ? (int) substr($latest, -4) + 1
            : 1;

        return $prefix . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
    }

    /*
    |--------------------------------------------------------------------------
    | TRACKING
    |--------------------------------------------------------------------------
    */

    /**
     * Find a procurement by its tracking code (rp_number).
     * Returns null when not found — caller decides the HTTP response.
     */
    public function findByTrackingCode(string $rpNumber): ?Procurement
    {
        return Procurement::where('rp_number', $rpNumber)->first();
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFIER: STATUS ACTIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Approve a pending procurement (Verifier / Director action).
     */
    public function approveStatus(Procurement $procurement): Procurement
    {
        $procurement->status = Procurement::STATUS_DISETUJUI;
        $procurement->save();

        event(new ActivityLogged(
            "Status pengadaan {$procurement->rp_number} disetujui oleh Verifikator."
        ));

        return $procurement;
    }

    /**
     * Reject a pending procurement (Verifier / Director action).
     */
    public function rejectStatus(Procurement $procurement): Procurement
    {
        $procurement->status = Procurement::STATUS_TIDAK_DISETUJUI;
        $procurement->save();

        event(new ActivityLogged(
            "Status pengadaan {$procurement->rp_number} ditolak oleh Verifikator."
        ));

        return $procurement;
    }

    /*
    |--------------------------------------------------------------------------
    | ADMIN: PHASE TRANSITIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Advance a procurement to the next phase.
     *
     * Flow: RP → TE → (RE-TE | PO) → PO
     * When transitioning from TE the caller may pass $target = 'PO'
     * to skip RE-TE; otherwise it defaults to RE-TE.
     */
    public function advancePhase(Procurement $procurement, ?string $target = null): Procurement
    {
        $nowStr = now()->format('Y-m-d');

        match ($procurement->phase) {
            Procurement::PHASE_RP => $this->transitionRpToTe($procurement, $nowStr),
            Procurement::PHASE_TE => $this->transitionTeForward($procurement, $nowStr, $target),
            Procurement::PHASE_RETE => $this->transitionReteToPo($procurement, $nowStr),
            default => null, // already at PO — nothing to do
        };

        $procurement->save();

        event(new ActivityLogged(
            "Fase pengadaan {$procurement->rp_number} disetujui ke fase {$procurement->phase}."
        ));

        return $procurement;
    }

    /**
     * Regress a procurement to the previous phase.
     *
     * Flow: PO → RE-TE → TE → RP
     */
    public function regressPhase(Procurement $procurement): Procurement
    {
        match ($procurement->phase) {
            Procurement::PHASE_TE   => $procurement->phase = Procurement::PHASE_RP,
            Procurement::PHASE_RETE => $procurement->phase = Procurement::PHASE_TE,
            Procurement::PHASE_PO   => $procurement->phase = Procurement::PHASE_RETE,
            default => null,
        };

        $procurement->save();

        event(new ActivityLogged(
            "Fase pengadaan {$procurement->rp_number} ditolak kembali ke fase {$procurement->phase}."
        ));

        return $procurement;
    }

    /*
    |--------------------------------------------------------------------------
    | PRIVATE: Phase Transition Helpers
    |--------------------------------------------------------------------------
    |
    | Each helper is a single-responsibility method that mutates the model
    | in memory. The caller (advancePhase) is responsible for ->save().
    |
    */

    private function transitionRpToTe(Procurement $procurement, string $date): void
    {
        $procurement->phase = Procurement::PHASE_TE;
        $procurement->te_in = $procurement->te_in ?: $date;
    }

    private function transitionTeForward(Procurement $procurement, string $date, ?string $target): void
    {
        if ($target === 'PO') {
            $procurement->phase = Procurement::PHASE_PO;
            $procurement->po    = $procurement->po ?: $date;
        } else {
            $procurement->phase  = Procurement::PHASE_RETE;
            $procurement->re_te  = $procurement->re_te ?: $date;
        }
    }

    private function transitionReteToPo(Procurement $procurement, string $date): void
    {
        $procurement->phase = Procurement::PHASE_PO;
        $procurement->po    = $procurement->po ?: $date;
    }
}
