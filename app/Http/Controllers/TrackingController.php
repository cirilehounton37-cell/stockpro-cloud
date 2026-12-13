<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductSerial;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function serials(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        $serials = ProductSerial::with(['product:id,designation,reference,warranty_months', 'client:id,name', 'sale:id,invoice_number'])
            ->when($search !== '', fn ($q) => $q->where(function ($sq) use ($search) {
                $sq->where('serial_number', 'like', "%{$search}%")
                    ->orWhere('imei', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('designation', 'like', "%{$search}%"));
            }))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->appends($request->except('page'));

        $products = Product::orderBy('designation')->get(['id', 'designation', 'reference', 'warranty_months']);
        $clients = Client::orderBy('name')->get(['id', 'name']);

        return view('tracking.serials', compact('serials', 'products', 'clients', 'search', 'status'));
    }

    public function storeSerial(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'product_id'    => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'serial_number' => [
                'required',
                'string',
                'max:120',
                Rule::unique('product_serials', 'serial_number')->where('company_id', $companyId),
            ],
            'imei'   => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(['in_stock', 'sold', 'defective', 'returned'])],
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('company_id', $companyId)],
            'notes'  => ['nullable', 'string', 'max:255'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $soldAt = $data['status'] === 'sold' ? Carbon::today() : null;
        $warrantyUntil = $soldAt && $product->warranty_months > 0
            ? $soldAt->copy()->addMonths((int) $product->warranty_months)
            : null;

        $serial = ProductSerial::create([
            'product_id'          => $product->id,
            'client_id'           => $data['client_id'] ?? null,
            'serial_number'       => $data['serial_number'],
            'imei'                => $data['imei'] ?? null,
            'status'              => $data['status'],
            'sold_at'             => $soldAt,
            'warranty_expires_at' => $warrantyUntil,
            'notes'               => $data['notes'] ?? null,
        ]);

        AuditService::log('serial.created', "Enregistrement N° série / IMEI {$serial->serial_number}", $serial);

        return redirect()->route('tracking.serials')->with('success', "Numéro de série {$serial->serial_number} enregistré.");
    }

    public function updateSerialStatus(Request $request, ProductSerial $serial): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'status'    => ['required', Rule::in(['in_stock', 'sold', 'defective', 'returned'])],
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('company_id', $companyId)],
        ]);

        $product = $serial->product;
        $soldAt = $data['status'] === 'sold' ? ($serial->sold_at ?: Carbon::today()) : $serial->sold_at;
        $warrantyUntil = ($data['status'] === 'sold' && $product && $product->warranty_months > 0)
            ? Carbon::parse($soldAt)->addMonths((int) $product->warranty_months)
            : $serial->warranty_expires_at;

        $serial->update([
            'status'              => $data['status'],
            'client_id'           => $data['client_id'] ?? $serial->client_id,
            'sold_at'             => $soldAt,
            'warranty_expires_at' => $warrantyUntil,
        ]);

        return back()->with('success', "Statut du N° {$serial->serial_number} mis à jour.");
    }

    public function batches(): View
    {
        $batches = ProductBatch::with('product:id,designation,reference,unit')
            ->orderBy('expiry_date')
            ->paginate(20);

        $products = Product::orderBy('designation')->get(['id', 'designation', 'reference', 'unit']);
        $today = Carbon::today();
        $soon = $today->copy()->addDays(30);

        return view('tracking.batches', compact('batches', 'products', 'today', 'soon'));
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'product_id'   => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'batch_number' => ['required', 'string', 'max:80'],
            'quantity'     => ['required', 'integer', 'min:0'],
            'expiry_date'  => ['required', 'date'],
            'notes'        => ['nullable', 'string', 'max:255'],
        ]);

        $batch = ProductBatch::create($data);
        AuditService::log('batch.created', "Lot {$batch->batch_number} (expiration {$batch->expiry_date->format('d/m/Y')})", $batch);

        return redirect()->route('tracking.batches')->with('success', "Lot {$batch->batch_number} enregistré.");
    }
}
