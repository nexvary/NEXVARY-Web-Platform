<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Brand;
use App\Support\PublicLocales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class BrandingController
{
    public function edit(Request $request)
    {
        $path = $request->query('page', '/');
        $locale = $request->query('lang', 'en');
        $path = is_string($path) && array_key_exists($path, Brand::paths()) ? $path : '/';
        $locale = is_string($locale) && array_key_exists($locale, PublicLocales::labels()) ? $locale : 'en';

        return view('white-label.editor', ['brand' => Brand::profile(), 'page' => Brand::page($path, $locale), 'path' => $path, 'locale' => $locale]);
    }

    public function update(Request $request): RedirectResponse
    {
        $fields = ['name' => ['required', 'string', 'max:100'], 'legal_name' => ['nullable', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:200'], 'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'], 'fax' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'], 'jurisdiction' => ['nullable', 'string', 'max:200']];
        $fields['origin'] = ['required', 'url:https', 'max:255', function ($attribute, $value, $fail): void {
            $parts = parse_url($value);
            if (! is_array($parts) || isset($parts['user'], $parts['pass']) || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment']) || ! in_array($parts['path'] ?? '', ['', '/'], true)) {
                $fail('Use an HTTPS origin without credentials, path, query or fragment.');
            }
        }];
        foreach (['accent', 'background'] as $color) {
            $fields[$color] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/D'];
        }
        foreach (['facebook', 'youtube', 'x'] as $social) {
            $fields[$social] = ['nullable', 'url:https', 'max:500'];
        }
        foreach (['logo_file', 'hero_file'] as $file) {
            $fields[$file] = ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'];
        }
        $fields['index_public_pages'] = ['required', 'boolean'];
        try {
            $validated = $request->validate($fields);
        } catch (ValidationException $error) {
            if (array_intersect(['logo_file', 'hero_file'], array_keys($error->errors())) !== [] && $request->allFiles() !== []) {
                request()->attributes->set('white_label_upload_rejected', true);
            }
            throw $error;
        }
        $profile = collect($validated)->except(['logo_file', 'hero_file', 'index_public_pages'])->map(fn ($value) => $value ?? '')->all();
        $profile['origin'] = rtrim($profile['origin'], '/');
        foreach (['logo', 'hero'] as $asset) {
            if ($request->hasFile($asset.'_file')) {
                $path = $request->file($asset.'_file')->store('branding', 'local');
                $profile[$asset] = '/brand-assets/'.basename($path);
            }
        }
        DB::transaction(function () use ($profile, $validated): void {
            DB::table('site_settings')->updateOrInsert(['key' => 'white_label.index_public_pages'], ['value' => $validated['index_public_pages'] ? '1' : '0', 'is_secret' => false, 'updated_at' => now(), 'created_at' => now()]);
            foreach ($profile as $key => $value) {
                DB::table('site_settings')->updateOrInsert(['key' => 'brand.'.$key], ['value' => $value, 'is_secret' => false, 'updated_at' => now(), 'created_at' => now()]);
            }
        });

        return back()->with('status', 'Saved / تم الحفظ');
    }

    public function page(Request $request): RedirectResponse
    {
        $v = $request->validate(['path' => ['required', Rule::in(array_keys(Brand::paths()))],
            'locale' => ['required', Rule::in(array_keys(PublicLocales::labels()))],
            'title' => ['required', 'string', 'max:160'], 'description' => ['required', 'string', 'max:400'],
            'heading' => ['required', 'string', 'max:200'], 'body' => ['nullable', 'string', 'max:20000']]);
        DB::table('site_settings')->updateOrInsert(['key' => Brand::pageKey($v['path'], $v['locale'])],
            ['value' => json_encode(collect($v)->only(['title', 'description', 'heading', 'body'])->all(), JSON_THROW_ON_ERROR), 'is_secret' => false, 'updated_at' => now(), 'created_at' => now()]);

        return back()->with('status', 'Saved / تم الحفظ');
    }

    public function asset(string $file)
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}\.(jpg|jpeg|png|webp)$/D', $file) && Storage::disk('local')->exists('branding/'.$file), 404);

        return response()->file(Storage::disk('local')->path('branding/'.$file), ['Cache-Control' => 'public, max-age=604800', 'X-Content-Type-Options' => 'nosniff']);
    }
}
