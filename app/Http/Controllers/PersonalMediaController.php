<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class PersonalMediaController
{
    public function update(Request $request, string $hash)
    {
        $data = $request->validate(['action' => 'required|in:details,private,public,delete,crop', 'alt_en' => 'nullable|string|max:180', 'alt_ar' => 'nullable|string|max:180', 'folder' => 'nullable|string|max:80',
            'width' => 'nullable|required_if:action,crop|integer|min:32|max:3000', 'x' => 'nullable|integer|min:0|max:99', 'y' => 'nullable|integer|min:0|max:99', 'span' => 'nullable|integer|min:1|max:100', 'height' => 'nullable|required_if:action,crop|integer|min:32|max:3000']);
        DB::transaction(function () use ($data, $hash, $request) {
            $asset = DB::table('content_blocks')->where('key', 'asset.'.$hash)->lockForUpdate()->first();
            abort_unless($asset, 404);
            $meta = json_decode($asset->body, true);
            $disk = Storage::disk('local');
            if ($data['action'] === 'crop') {
                abort_unless(str_starts_with($meta['mime'], 'image/') && function_exists('imagewebp'), 422);
                $image = @imagecreatefromstring($disk->get('personal/'.$hash));
                abort_unless($image, 422);
                $width = (int) $data['width'];
                $height = (int) $data['height'];
                $scale = min(imagesx($image) / $width, imagesy($image) / $height) * ($data['span'] ?? 100) / 100;
                $w = max(1, (int) ($width * $scale));
                $h = max(1, (int) ($height * $scale));
                $left = (int) ((imagesx($image) - $w) * ($data['x'] ?? 50) / 100);
                $top = (int) ((imagesy($image) - $h) * ($data['y'] ?? 50) / 100);
                $out = imagecreatetruecolor($width, $height);
                imagealphablending($out, false);
                imagesavealpha($out, true);
                imagecopyresampled($out, $image, 0, 0, $left, $top, $width, $height, $w, $h);
                ob_start();
                imagewebp($out, null, 88);
                $bytes = ob_get_clean();
                abort_unless($bytes, 422);
                $id = hash('sha256', $bytes);
                if (DB::table('content_blocks')->where('key', 'asset.'.$id)->exists()) {
                    return;
                }
                abort_unless($disk->put('personal/'.$id, $bytes), 500);
                $meta['mime'] = 'image/webp';
                DB::table('content_blocks')->insert(['key' => 'asset.'.$id, 'locale' => 'en', 'title' => $asset->title."-{$width}x{$height}.webp", 'body' => json_encode($meta, JSON_THROW_ON_ERROR), 'is_published' => false, 'created_at' => now(), 'updated_at' => now()]);

                return;
            }
            if (in_array($data['action'], ['private', 'delete'])) {
                $linked = DB::table('content_blocks')->where('key', 'not like', 'asset.%')->where('body', 'like', "%$hash%")->exists();
                if ($linked || ($data['action'] === 'delete' && DB::table('personal_revisions')->where('body', 'like', "%$hash%")->exists())) {
                    throw ValidationException::withMessages(['asset' => app()->isLocale('ar') ? 'الملف مرتبط بمحتوى أو إصدار محفوظ.' : 'This file is used in content or a saved revision.']);
                }
            }
            if ($data['action'] === 'delete') {
                DB::table('content_blocks')->where('id', $asset->id)->delete();
                abort_unless($disk->delete('personal/'.$hash), 500);

                return;
            }
            if ($data['action'] === 'details') {
                $meta = $request->only('alt_en', 'alt_ar', 'folder') + $meta;
            }
            DB::table('content_blocks')->where('id', $asset->id)->update(['is_published' => match ($data['action']) {
                'public' => true,'private' => false,default => $asset->is_published
            },
                'body' => json_encode($meta, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        });

        return back()->with('saved', true);
    }
}
