<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\LocalSeoAudit;
use App\Support\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WhiteLabelSeoController
{
    public function index(Request $request)
    {
        $audit = DB::table('white_label_seo_audits')->latest('id')->first();

        return view('white-label.seo', [
            'brand' => Brand::profile(),
            'locale' => $request->query('lang') === 'ar' ? 'ar' : 'en',
            'audit' => $audit,
            'scores' => $audit ? json_decode($audit->scores, true, flags: JSON_THROW_ON_ERROR) : [],
            'pages' => $audit ? json_decode($audit->pages, true, flags: JSON_THROW_ON_ERROR) : [],
        ]);
    }

    public function store(LocalSeoAudit $auditor): RedirectResponse
    {
        $auditor->run();

        return back()->with('status', 'Audit saved / تم حفظ التدقيق');
    }
}
