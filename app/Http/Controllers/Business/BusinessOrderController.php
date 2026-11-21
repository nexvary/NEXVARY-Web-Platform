<?php

declare(strict_types=1);

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessDocument;
use App\Models\BusinessOrder;
use App\Services\Business\DocumentStore;
use App\Services\Business\OrderManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BusinessOrderController extends Controller
{
    public function __construct(
        private readonly OrderManager $orders,
        private readonly DocumentStore $documents,
    ) {}

    public function lookup(Request $request): View
    {
        $ar = app()->getLocale() === 'ar';
        $order = null;
        $error = null;

        if ($request->has('ref') && $request->has('email')) {
            $order = BusinessOrder::where('reference', strtoupper((string) $request->input('ref')))
                ->where('customer_email', strtolower((string) $request->input('email')))
                ->first();

            if (! $order) {
                $error = $ar
                    ? 'لم يُعثر على طلب بهذه البيانات. تحقق من الرقع المرجعي وعنوان البريد الإلكتروني.'
                    : 'No order found with these details. Please check your reference number and email address.';
            }
        }

        return view('business.order-status', compact('ar', 'order', 'error'));
    }

    public function confirmation(Request $request, string $ref): View
    {
        $ar = app()->getLocale() === 'ar';
        $order = BusinessOrder::where('reference', strtoupper($ref))->firstOrFail();

        return view('business.confirmation', compact('ar', 'order'));
    }

    public function show(Request $request, string $ref): View
    {
        $ar = app()->getLocale() === 'ar';
        $order = BusinessOrder::with(['items.service', 'statusHistory', 'documents', 'messages'])
            ->where('reference', strtoupper($ref))
            ->where('customer_email', strtolower((string) $request->query('email', '')))
            ->firstOrFail();

        return view('business.portal.order', compact('ar', 'order'));
    }

    public function downloadDocument(Request $request, string $ref, int $docId): StreamedResponse
    {
        $order = BusinessOrder::where('reference', strtoupper($ref))
            ->where('customer_email', strtolower((string) $request->query('email', '')))
            ->firstOrFail();

        $document = BusinessDocument::where('id', $docId)
            ->where('order_id', $order->id)
            ->where('direction', 'nexvary_delivery')
            ->firstOrFail();

        return $this->documents->secureDownload($document, $order);
    }
}
