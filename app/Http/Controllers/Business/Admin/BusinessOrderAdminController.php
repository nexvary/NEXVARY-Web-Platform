<?php

declare(strict_types=1);

namespace App\Http\Controllers\Business\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessDocument;
use App\Models\BusinessOrder;
use App\Services\Business\DocumentStore;
use App\Services\Business\OrderManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class BusinessOrderAdminController extends Controller
{
    public function __construct(
        private readonly OrderManager $orders,
        private readonly DocumentStore $documents,
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $query = BusinessOrder::with('items')->latest('submitted_at');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $orders = $query->paginate(20);

        return view('admin.business.orders', compact('orders', 'status'));
    }

    public function show(Request $request, int $id): View
    {
        $order = BusinessOrder::with([
            'items.service', 'statusHistory', 'documents', 'messages', 'bundle',
        ])->findOrFail($id);

        return view('admin.business.order-detail', compact('order'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $order = BusinessOrder::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', Rule::in(BusinessOrder::STATUSES)],
            'note' => ['required', 'string', 'max:1000'],
            'notify_customer' => ['boolean'],
        ]);

        $this->orders->transitionStatus(
            $order,
            $validated['status'],
            $validated['note'],
            (string) ($request->user()?->email ?? 'admin'),
            (bool) ($validated['notify_customer'] ?? false),
        );

        return back()->with('success', 'Order status updated.');
    }

    public function sendMessage(Request $request, int $id): RedirectResponse
    {
        $order = BusinessOrder::findOrFail($id);
        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $this->orders->addMessage(
            $order,
            'nexvary',
            $validated['body'],
            'Nexvary Support',
        );

        return back()->with('success', 'Message sent.');
    }

    public function uploadDocument(Request $request, int $id): RedirectResponse
    {
        $order = BusinessOrder::findOrFail($id);
        $request->validate([
            'document' => ['required', 'file', 'max:10240'],
            'label' => ['required', 'string', 'max:200'],
        ]);

        $this->orders->attachDocument(
            $order,
            $request->file('document'),
            $request->input('label'),
            'nexvary_delivery',
            (string) ($request->user()?->email ?? 'admin'),
        );

        return back()->with('success', 'Document uploaded.');
    }

    public function downloadDocument(Request $request, int $orderId, int $docId): mixed
    {
        $order = BusinessOrder::findOrFail($orderId);
        $document = BusinessDocument::where('id', $docId)->where('order_id', $order->id)->firstOrFail();

        return $this->documents->secureDownload($document, $order);
    }

    public function saveNotes(Request $request, int $id): RedirectResponse
    {
        $order = BusinessOrder::findOrFail($id);
        $validated = $request->validate(['internal_notes' => ['nullable', 'string', 'max:5000']]);
        $order->update(['internal_notes' => $validated['internal_notes']]);

        return back()->with('success', 'Notes saved.');
    }
}
