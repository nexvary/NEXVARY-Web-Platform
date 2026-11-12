<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\WhiteLabel\StructuredData;
use App\Support\Brand;
use App\Support\PublicLocales;
use App\Support\SecurityAudit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class WhiteLabelSchemaController
{
    public function index(Request $request)
    {
        return view('white-label.schema', ['brand' => Brand::profile(), 'locale' => $request->query('lang') === 'ar' ? 'ar' : 'en']);
    }

    public function save(Request $request, StructuredData $schemas)
    {
        $validated = $request->validate([
            'path' => ['required', Rule::in(array_keys(Brand::paths()))], 'locale' => ['required', Rule::in(array_keys(PublicLocales::labels()))],
            'type' => ['required', Rule::in([...StructuredData::TYPES, 'remove'])],
            'truthful' => ['accepted'],
            'name' => ['required_if:type,LocalBusiness,SoftwareApplication,Product,Article', 'nullable', 'string', 'max:160'],
            'description' => ['required_if:type,LocalBusiness,SoftwareApplication,Product,Article', 'nullable', 'string', 'max:1000'],
            'address' => ['required_if:type,LocalBusiness', 'nullable', 'string', 'max:300'],
            'city' => ['required_if:type,LocalBusiness', 'nullable', 'string', 'max:100'],
            'country' => ['required_if:type,LocalBusiness', 'nullable', 'regex:/^[A-Za-z]{2}$/D'],
            'category' => ['required_if:type,SoftwareApplication', 'nullable', Rule::in(['BusinessApplication', 'DeveloperApplication', 'SecurityApplication', 'EducationalApplication', 'UtilitiesApplication'])],
            'operating_system' => ['required_if:type,SoftwareApplication', 'nullable', 'string', 'max:100'],
            'author' => ['required_if:type,Article', 'nullable', 'string', 'max:160'],
            'published' => ['required_if:type,Article', 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'faq' => ['required_if:type,FAQPage', 'nullable', 'array', 'max:3'],
            'faq.*.question' => ['nullable', 'string', 'max:300'], 'faq.*.answer' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($validated['type'] === 'FAQPage') {
            validator(['question' => $validated['faq'][0]['question'] ?? null, 'answer' => $validated['faq'][0]['answer'] ?? null], ['question' => ['required', 'string'], 'answer' => ['required', 'string']])->validate();
        }
        if ($validated['type'] === 'remove') {
            $schemas->remove($validated['path'], $validated['locale']);
        } else {
            $schemas->save($validated['path'], $validated['locale'], $validated);
        }
        SecurityAudit::record($request, 'structured_data.changed', ['type' => $validated['type']]);

        return back()->with('status', 'Structured data saved / تم حفظ البيانات المنظمة');
    }
}
