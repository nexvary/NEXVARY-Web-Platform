<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class PersonalMetadata
{
    private static function fetch(string $url): array
    {
        $response = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(12)
            ->withOptions(['progress' => static function ($size, $received) {
                if (max($size, $received) > 2097152) {
                    throw new \LengthException('Metadata size limit');
                }
            }])->get($url);
        if (! $response->ok()) {
            return [];
        }
        $stream = $response->toPsrResponse()->getBody();
        $raw = '';
        while (! $stream->eof() && strlen($raw) <= 2097152) {
            $part = $stream->read(65536);
            if ($part === '') {
                break;
            }
            $raw .= $part;
        }
        $stream->close();
        $data = json_decode($raw, true, 64);

        return is_array($data) && strlen($raw) <= 2097152 ? $data : [];
    }

    public static function lookup(string $id): array
    {
        if (preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[X0-9]$/D', $id)) {
            $groups = self::fetch("https://pub.orcid.org/v3.0/$id/works")['group'] ?? [];
            $choices = [];
            foreach (array_slice($groups, 0, 60) as $group) {
                $work = data_get($group, 'work-summary.0');
                $doi = collect(data_get($work, 'external-ids.external-id', []))->firstWhere('external-id-type', 'doi');
                $title = data_get($work, 'title.title.value');
                if (is_string($title)) {
                    $choices[] = ['title' => Str::limit($title, 175), 'doi' => $doi['external-id-value'] ?? '', 'orcid' => $id];
                }
            }

            return $choices;
        }
        if (ctype_digit($id)) {
            $id = "10.5281/zenodo.$id";
        }
        abort_unless(preg_match('~^10\.\d{4,9}/[a-zA-Z0-9._/-]+$~D', $id), 422);
        if (preg_match('~^10\.5281/zenodo\.(\d+)$~iD', $id, $matches)) {
            $record = $matches[1];
            try {
                $json = self::fetch("https://zenodo.org/api/records/$record");
            } catch (ConnectionException) {
                $json = [];
            }
            $z = $json['metadata'] ?? [];
            if (! empty($z['title'])) {
                return [['title' => $z['title'], 'doi' => $z['doi'] ?? $id, 'date' => $z['publication_date'] ?? null,
                    'authors' => collect($z['creators'] ?? [])->pluck('name')->implode('; '), 'publisher' => 'Zenodo',
                    'abstract' => strip_tags($z['description'] ?? ''), 'zenodo' => "https://zenodo.org/records/$record"]];
            }
            $json = self::fetch("https://api.datacite.org/dois/10.5281/zenodo.$record");
            $d = data_get($json, 'data.attributes', []);
            if (strtolower($d['doi'] ?? '') !== strtolower($id) || empty($d['titles'][0]['title'])) {
                return [];
            }

            return [['title' => $d['titles'][0]['title'], 'doi' => $d['doi'], 'publisher' => $d['publisher'] ?? null,
                'date' => collect($d['dates'] ?? [])->firstWhere('dateType', 'Issued')['date'] ?? null,
                'type' => data_get($d, 'types.resourceTypeGeneral'), 'version' => $d['version'] ?? null,
                'authors' => collect($d['creators'] ?? [])->pluck('name')->implode('; '),
                'abstract' => strip_tags(data_get($d, 'descriptions.0.description', '')),
                'license' => data_get($d, 'rightsList.0.rights'), 'zenodo' => "https://zenodo.org/records/$record"]];
        }
        $cross = self::fetch('https://api.crossref.org/works/'.rawurlencode($id))['message'] ?? [];
        if (empty($cross['title'][0])) {
            return [];
        }
        $date = data_get($cross, 'issued.date-parts.0', []);

        return [['title' => $cross['title'][0], 'doi' => $cross['DOI'] ?? $id, 'publisher' => $cross['publisher'] ?? null,
            'authors' => collect($cross['author'] ?? [])->map(fn ($a) => trim(($a['given'] ?? '').' '.($a['family'] ?? $a['name'] ?? '')))->implode('; '),
            'date' => count($date) === 3 ? sprintf('%04d-%02d-%02d', ...$date) : null, 'abstract' => strip_tags($cross['abstract'] ?? ''),
            'type' => $cross['type'] ?? null, 'url' => 'https://doi.org/'.$id]];
    }
}
