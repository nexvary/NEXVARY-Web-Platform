<?php

namespace Tests\Personal;

use App\Support\PersonalChannel;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class PersonalChannelTest extends TestCase
{
    public function test_signed_public_distribution_is_checked_before_staging(): void
    {
        $root = sys_get_temp_dir().'/channel-'.bin2hex(random_bytes(10));
        mkdir($root.'/me-releases', 0700, true);
        $name = 'NEXVARY-ME-1.0.0-rc.6.41';
        $base = base_path('docs/personal-site/dist/'.$name);
        copy($base.'.pub', $root.'/me-trust.pub');
        $tamper = true;
        Http::preventStrayRequests();
        Http::fake(function ($request) use ($name, $base, &$tamper) {
            if (str_starts_with($request->url(), 'https://api.github.com/')) {
                return Http::response([['name' => $name.'.sig', 'size' => 128], ['name' => $name.'.zip', 'size' => filesize($base.'.zip')]]);
            }
            $suffix = substr(basename($request->url()), strlen($name));
            $this->assertContains($suffix, ['.zip', '.sig', '.json', '.files.json']);

            return Http::response($tamper && $suffix === '.zip' ? 'changed' : file_get_contents($base.$suffix));
        });
        try {
            $channel = new PersonalChannel;
            $this->assertNull($channel->check($root, '1.0.0-rc.6.41'));
            $offer = $channel->check($root, '1.0.0-rc.6.4');
            $this->assertSame('1.0.0-rc.6.41', $offer['version']);
            foreach ([str_repeat('0', 64), $offer['digest']] as $digest) {
                try {
                    $channel->check($root, '1.0.0-rc.6.4', true, $digest);
                    $this->fail('Substitution allowed');
                } catch (RuntimeException $e) {
                    $this->assertContains($e->getMessage(), ['version', 'checksum']);
                    $this->assertFileDoesNotExist($root.'/me-releases/'.$name.'.json');
                    $this->assertDirectoryDoesNotExist($root.'/me-releases/.incoming');
                }
            }
            $tamper = false;
            $channel->check($root, '1.0.0-rc.6.4', true, $offer['digest']);
            $this->assertFileEquals($base.'.zip', $root.'/me-releases/'.$name.'.zip');
            $this->assertFileDoesNotExist($root.'/nexvary_me/storage/app/private/update-request.json');
        } finally {
            File::deleteDirectory($root);
        }
    }
}
