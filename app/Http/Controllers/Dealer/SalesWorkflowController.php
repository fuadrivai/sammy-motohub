<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Motorcycle;
use App\Models\SalesOrder;
use App\Models\SalesOrderDocument;
use App\Models\SalesPayment;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesWorkflowController extends Controller
{
    private const DOCUMENT_TYPES = ['identity_card', 'family_card', 'income_proof', 'other'];

    public function storeDocument(Request $request, SalesOrder $sale): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $this->ensureDocumentsCanBeModified($sale);
        $validated = $request->validate([
            'document_type' => ['required', Rule::in(self::DOCUMENT_TYPES)],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $filePath = $request->file('file')->store('sales-orders/'.$sale->id.'/documents', 'local');
        if (! $filePath) {
            throw new \RuntimeException('Dokumen gagal disimpan. Silakan coba kembali.');
        }

        $sale->documents()->create([
            'document_type' => $validated['document_type'],
            'file_path' => $filePath,
            'status' => 'received',
            'notes' => $validated['notes'] ?? null,
            'created_by_id' => $request->user()->id,
        ]);

        $this->recordSalesActivity($sale, $request, 'document_received', 'Dokumen '.$validated['document_type'].' diterima.');

        return back()->with('success', 'Dokumen berhasil disimpan secara privat.');
    }

    public function downloadDocument(Request $request, SalesOrder $sale, SalesOrderDocument $document): StreamedResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $document = $sale->documents()->whereKey($document->id)->firstOrFail();
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, basename($document->file_path));
    }

    public function destroyDocument(Request $request, SalesOrder $sale, SalesOrderDocument $document): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $document = $sale->documents()->whereKey($document->id)->firstOrFail();
        $this->ensureDocumentsCanBeModified($sale);

        $filePath = $document->file_path;
        if ($filePath && ! str_starts_with($filePath, 'sales-orders/'.$sale->id.'/documents/')) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if ($filePath && $disk->exists($filePath) && ! $disk->delete($filePath)) {
            throw new \RuntimeException('Dokumen gagal dihapus. Silakan coba kembali.');
        }

        $documentType = $document->document_type;
        $document->deleteOrFail();
        $this->recordSalesActivity($sale, $request, 'document_deleted', 'Dokumen '.$documentType.' dihapus.');

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    public function previewDocument(Request $request, SalesOrder $sale, SalesOrderDocument $document): StreamedResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $document = $sale->documents()->whereKey($document->id)->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($document->file_path && $disk->exists($document->file_path), 404);

        $mimeType = $disk->mimeType($document->file_path);
        abort_unless(in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png'], true), 415);

        return $disk->response(
            $document->file_path,
            basename($document->file_path),
            ['Content-Type' => $mimeType, 'X-Content-Type-Options' => 'nosniff'],
        );
    }

    public function storeSurvey(Request $request, SalesOrder $sale): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['scheduled', 'passed', 'failed'])],
            'scheduled_date' => ['nullable', 'date', 'required_if:status,scheduled'],
            'address' => ['nullable', 'string', 'max:2000'],
            'result' => ['nullable', 'string', 'max:5000'],
        ]);

        if (in_array($validated['status'], ['passed', 'failed'], true) && empty($validated['result'])) {
            throw ValidationException::withMessages(['result' => 'Catatan hasil survei wajib diisi.']);
        }

        $sale->surveys()->create([
            ...$validated,
            'created_by_id' => $request->user()->id,
        ]);
        $sale->update([
            'status' => match ($validated['status']) {
                'passed' => 'survey_passed',
                'failed' => 'survey_failed',
                default => 'survey_scheduled',
            },
        ]);
        $this->recordSalesActivity($sale, $request, 'survey_'.$validated['status'], 'Hasil survei: '.$validated['status'].'.');

        return back()->with('success', 'Data survei berhasil dicatat.');
    }

    public function storeCreditApplication(Request $request, SalesOrder $sale): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        if ($sale->payment_method !== 'leasing') {
            throw ValidationException::withMessages(['payment_method' => 'Pengajuan leasing hanya tersedia untuk transaksi kredit.']);
        }

        $this->ensureCreditApplicationPrerequisites($sale);

        $availableStatuses = $request->user()->isSalesManager()
            ? ['draft', 'submitted', 'approved', 'rejected']
            : ['draft', 'submitted'];

        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'requested_amount' => ['required', 'numeric', 'min:0'],
            'down_payment' => ['required', 'numeric', 'min:0', 'max:'.$sale->total],
            'tenor' => ['nullable', 'integer', 'min:1', 'max:84'],
            'status' => ['required', Rule::in($availableStatuses)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $application = $sale->creditApplications()->create([
            ...$validated,
            'created_by_id' => $request->user()->id,
        ]);

        $sale->update([
            'down_payment' => $application->down_payment,
            'status' => match ($application->status) {
                'draft' => 'leasing_draft',
                'approved' => 'leasing_approved',
                'rejected' => 'leasing_rejected',
                'submitted' => 'leasing_submitted',
            },
        ]);
        $this->recordSalesActivity($sale, $request, 'leasing_'.$application->status, 'Status pengajuan leasing: '.$application->status.'.');

        return back()->with('success', 'Pengajuan leasing berhasil dicatat.');
    }

    public function storePayment(Request $request, SalesOrder $sale): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = DB::transaction(function () use ($request, $sale, $validated): SalesPayment {
            $lockedSale = SalesOrder::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            $isLeasing = $lockedSale->payment_method === 'leasing';

            if ($isLeasing && $lockedSale->creditApplication?->status !== 'approved') {
                throw ValidationException::withMessages(['amount' => 'Leasing harus disetujui sebelum pembayaran DP dicatat.']);
            }

            $paymentType = $isLeasing ? 'down_payment' : 'cash';
            $requiredCents = $this->requiredPaymentCents($lockedSale);
            $existingCents = $this->paymentCents($lockedSale, ['pending', 'confirmed']);
            $amountCents = (int) round((float) $validated['amount'] * 100);

            if ($existingCents + $amountCents > $requiredCents) {
                throw ValidationException::withMessages(['amount' => 'Jumlah pembayaran melebihi sisa kewajiban transaksi.']);
            }

            return $lockedSale->payments()->create([
                ...$validated,
                'payment_type' => $paymentType,
                'status' => $request->user()->isSalesManager() ? 'confirmed' : 'pending',
                'created_by_id' => $request->user()->id,
            ]);
        });

        if ($payment->status === 'confirmed') {
            $this->refreshPaymentStage($sale);
        }

        $this->recordSalesActivity(
            $sale,
            $request,
            'payment_recorded',
            'Pembayaran '.($payment->status === 'pending' ? 'menunggu verifikasi admin' : 'terkonfirmasi').'.',
        );

        return back()->with('success', 'Pembayaran berhasil dicatat.');
    }

    public function reviewPayment(Request $request, SalesOrder $sale, SalesPayment $payment): RedirectResponse
    {
        abort_unless($request->user()->isSalesManager(), 403);
        $this->authorizeSalesOrder($request, $sale);
        $payment = $sale->payments()->whereKey($payment->id)->firstOrFail();
        $validated = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'rejected'])],
        ]);

        if ($payment->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Hanya pembayaran yang menunggu verifikasi yang dapat ditinjau.']);
        }

        $payment->update(['status' => $validated['status']]);
        if ($payment->status === 'confirmed') {
            $this->refreshPaymentStage($sale);
        }
        $this->recordSalesActivity($sale, $request, 'payment_'.$payment->status, 'Pembayaran '.$payment->status.'.');

        return back()->with('success', 'Status pembayaran diperbarui.');
    }

    public function storeDelivery(Request $request, SalesOrder $sale): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $validated = $request->validate([
            'method' => ['required', Rule::in(['pickup', 'delivery'])],
            'scheduled_at' => ['required', 'date'],
            'address' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('method') === 'delivery')],
        ]);

        $this->ensurePaymentReady($sale);
        if (in_array($sale->status, ['delivered', 'cancelled'], true)) {
            throw ValidationException::withMessages(['method' => 'Sales Order ini sudah selesai dan tidak dapat dijadwalkan.']);
        }

        $delivery = $sale->delivery;
        if ($delivery && $delivery->status === 'scheduled') {
            $delivery->update([
                ...$validated,
                'created_by_id' => $request->user()->id,
            ]);
        } else {
            $delivery = $sale->deliveries()->create([
                ...$validated,
                'status' => 'scheduled',
                'created_by_id' => $request->user()->id,
            ]);
        }

        $sale->update(['status' => 'delivery_scheduled']);
        $this->recordSalesActivity($sale, $request, 'delivery_scheduled', 'Serah-terima dijadwalkan pada '.$delivery->scheduled_at.'.');

        return back()->with('success', 'Jadwal serah-terima berhasil disimpan.');
    }

    public function confirmDelivery(Request $request, SalesOrder $sale): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $validated = $request->validate([
            'received_by' => ['required', 'string', 'max:255'],
            'delivered_at' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($request, $sale, $validated): void {
            $lockedSale = SalesOrder::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedSale->status, ['delivered', 'cancelled'], true)) {
                throw ValidationException::withMessages(['received_by' => 'Sales Order ini sudah selesai.']);
            }

            $delivery = $lockedSale->delivery;
            if (! $delivery || $delivery->status !== 'scheduled') {
                throw ValidationException::withMessages(['received_by' => 'Jadwalkan serah-terima sebelum mengonfirmasi penyerahan.']);
            }

            $this->ensurePaymentReady($lockedSale);
            $motorcycle = Motorcycle::whereKey($lockedSale->motorcycle_id)->lockForUpdate()->first();
            if (! $motorcycle || $motorcycle->stock_status !== 'reserved') {
                throw ValidationException::withMessages(['received_by' => 'Unit tidak lagi berstatus reservasi untuk Sales Order ini.']);
            }

            $deliveredAt = $validated['delivered_at'];
            $fromLocationId = $motorcycle->current_location_id;
            $delivery->update([
                'status' => 'delivered',
                'received_by' => $validated['received_by'],
                'delivered_at' => $deliveredAt,
                'confirmed_by_id' => $request->user()->id,
            ]);
            $lockedSale->update(['status' => 'delivered']);
            $motorcycle->update([
                'stock_status' => 'sold',
                'current_location_id' => null,
            ]);
            StockMovement::create([
                'motorcycle_id' => $motorcycle->id,
                'movement_type' => 'sale',
                'reference_type' => SalesOrder::class,
                'reference_id' => $lockedSale->id,
                'from_location_id' => $fromLocationId,
                'to_location_id' => null,
                'movement_date' => $deliveredAt,
                'notes' => 'Diserahterimakan ke customer '.$lockedSale->customer->name.' melalui SO '.$lockedSale->so_number.'.',
                'created_by' => $request->user()->id,
            ]);

            if ($lockedSale->salesLead) {
                $lockedSale->salesLead->update([
                    'status' => 'won',
                    'lost_reason' => null,
                ]);
                $lockedSale->salesLead->activities()->create([
                    'user_id' => $request->user()->id,
                    'activity_type' => 'sale_delivered',
                    'description' => 'Motor diserahterimakan melalui SO '.$lockedSale->so_number.'.',
                    'happened_at' => $deliveredAt,
                ]);
            }
        });

        return back()->with('success', 'Serah-terima berhasil dikonfirmasi; unit ditandai terjual.');
    }

    public function cancel(Request $request, SalesOrder $sale): RedirectResponse
    {
        $this->authorizeSalesOrder($request, $sale);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $sale, $validated): void {
            $lockedSale = SalesOrder::whereKey($sale->id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedSale->status, ['delivered', 'cancelled'], true)) {
                throw ValidationException::withMessages(['reason' => 'Sales Order yang sudah selesai tidak dapat dibatalkan.']);
            }

            if ($lockedSale->motorcycle_id) {
                $motorcycle = Motorcycle::whereKey($lockedSale->motorcycle_id)->lockForUpdate()->first();
                if ($motorcycle && $motorcycle->stock_status === 'reserved') {
                    $motorcycle->update(['stock_status' => 'available']);
                }
            }

            $lockedSale->update(['status' => 'cancelled']);
            $lockedSale->deliveries()
                ->where('status', 'scheduled')
                ->update(['status' => 'cancelled']);

            if ($lockedSale->salesLead) {
                $lockedSale->salesLead->update([
                    'status' => 'lost',
                    'lost_reason' => $validated['reason'],
                ]);
                $lockedSale->salesLead->activities()->create([
                    'user_id' => $request->user()->id,
                    'activity_type' => 'sale_cancelled',
                    'description' => 'Sales Order '.$lockedSale->so_number.' dibatalkan. Alasan: '.$validated['reason'],
                    'happened_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Sales Order dibatalkan dan unit yang direservasi dilepas kembali.');
    }

    private function refreshPaymentStage(SalesOrder $sale): void
    {
        $sale->refresh();
        if ($this->paymentCents($sale, ['confirmed']) < $this->requiredPaymentCents($sale)) {
            $sale->update(['status' => 'payment_pending']);

            return;
        }

        $sale->update(['status' => $sale->payment_method === 'leasing' ? 'dp_paid' : 'paid']);
    }

    private function ensurePaymentReady(SalesOrder $sale): void
    {
        if ($sale->payment_method === 'leasing' && $sale->creditApplication?->status !== 'approved') {
            throw ValidationException::withMessages(['delivery' => 'Pengajuan leasing harus disetujui sebelum serah-terima.']);
        }

        if ($this->paymentCents($sale, ['confirmed']) < $this->requiredPaymentCents($sale)) {
            throw ValidationException::withMessages(['delivery' => 'Pembayaran lunas atau DP sesuai transaksi harus terkonfirmasi sebelum serah-terima.']);
        }
    }

    private function ensureCreditApplicationPrerequisites(SalesOrder $sale): void
    {
        $requiredDocuments = ['identity_card', 'family_card', 'income_proof'];
        $receivedDocuments = $sale->documents()
            ->whereIn('document_type', $requiredDocuments)
            ->where('status', 'received')
            ->distinct()
            ->count('document_type');

        if ($receivedDocuments !== count($requiredDocuments)) {
            throw ValidationException::withMessages(['status' => 'Unggah KTP, Kartu Keluarga, dan bukti penghasilan sebelum pengajuan leasing.']);
        }

        if ($sale->surveys()->latest('id')->value('status') !== 'passed') {
            throw ValidationException::withMessages(['status' => 'Survey tempat harus berstatus lolos sebelum pengajuan leasing.']);
        }
    }

    private function ensureDocumentsCanBeModified(SalesOrder $sale): void
    {
        if (in_array($sale->status, ['delivered', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'document' => 'Dokumen tidak dapat diubah setelah Sales Order selesai atau dibatalkan.',
            ]);
        }
    }

    private function paymentCents(SalesOrder $sale, array $statuses): int
    {
        return (int) round((float) $sale->payments()->whereIn('status', $statuses)->sum('amount') * 100);
    }

    private function requiredPaymentCents(SalesOrder $sale): int
    {
        $required = $sale->payment_method === 'leasing' ? $sale->down_payment : $sale->total;

        return (int) round((float) $required * 100);
    }

    private function authorizeSalesOrder(Request $request, SalesOrder $sale): void
    {
        abort_unless(
            $request->user()->hasGlobalRoleScope()
                || ($request->user()->isBranchAdmin() && (int) $sale->branch_id === (int) $request->user()->branch_id)
                || ($request->user()->isSales() && (int) $sale->sales_person_id === (int) $request->user()->id),
            403,
        );
    }

    private function recordSalesActivity(SalesOrder $sale, Request $request, string $type, string $description): void
    {
        $sale->salesLead?->activities()->create([
            'user_id' => $request->user()->id,
            'activity_type' => $type,
            'description' => $description,
            'happened_at' => now(),
        ]);
    }
}
