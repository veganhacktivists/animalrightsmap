<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../src/submission.php';

class SubmissionTest extends TestCase
{
    private function validFields(): array
    {
        return [
            'name'             => 'Test Person',
            'email'            => 'test@example.com',
            'groupNames'       => 'Test Group',
            'socialMediaLinks' => 'https://example.com/group',
            'regions'          => 'London',
            'message'          => 'Hello',
        ];
    }

    public function testClientIpUsesRemoteAddrWithoutForwardedHeader(): void
    {
        $this->assertSame('203.0.113.7', arm_client_ip(['REMOTE_ADDR' => '203.0.113.7']));
    }

    public function testClientIpFallsBackToUnknown(): void
    {
        $this->assertSame('unknown', arm_client_ip([]));
    }

    public function testClientIpPrefersForwardedHeader(): void
    {
        $this->assertSame('203.0.113.7', arm_client_ip([
            'HTTP_X_FORWARDED_FOR' => '203.0.113.7',
            'REMOTE_ADDR'          => '10.0.0.1',
        ]));
    }

    public function testClientIpTakesTheLastForwardedEntry(): void
    {
        // A client can prepend anything it likes; Traefik appends the real
        // peer last, so only the last entry is trustworthy.
        $this->assertSame('198.51.100.9', arm_client_ip([
            'HTTP_X_FORWARDED_FOR' => '1.2.3.4, 5.6.7.8, 198.51.100.9',
        ]));
    }

    public function testClientIpTrimsWhitespace(): void
    {
        $this->assertSame('198.51.100.9', arm_client_ip([
            'HTTP_X_FORWARDED_FOR' => "1.2.3.4,   198.51.100.9   ",
        ]));
    }

    public function testClientIpUsesCloudflareHeaderWhenPeerIsCloudflare(): void
    {
        $this->assertSame('203.0.113.7', arm_client_ip([
            'HTTP_X_FORWARDED_FOR'  => '1.2.3.4, 172.70.1.2',
            'HTTP_CF_CONNECTING_IP' => '203.0.113.7',
        ]));
    }

    public function testClientIpUsesCloudflareHeaderWhenPeerIsCloudflareIpv6(): void
    {
        $this->assertSame('2001:db8:1:2::/64', arm_client_ip([
            'HTTP_X_FORWARDED_FOR'  => '2a06:98c1:3120::3',
            'HTTP_CF_CONNECTING_IP' => '2001:db8:1:2:aaaa::7',
        ]));
    }

    public function testClientIpKeysIpv6OnTheSlash64(): void
    {
        $this->assertSame(
            arm_client_ip(['REMOTE_ADDR' => '2001:db8:1:2::1']),
            arm_client_ip(['REMOTE_ADDR' => '2001:db8:1:2:ffff:ffff:ffff:ffff'])
        );
        $this->assertNotSame(
            arm_client_ip(['REMOTE_ADDR' => '2001:db8:1:2::1']),
            arm_client_ip(['REMOTE_ADDR' => '2001:db8:1:3::1'])
        );
    }

    public function testClientIpIgnoresCloudflareHeaderFromDirectClient(): void
    {
        // Hitting the origin directly, a client can send any CF-Connecting-IP.
        $this->assertSame('198.51.100.9', arm_client_ip([
            'HTTP_X_FORWARDED_FOR'  => '198.51.100.9',
            'HTTP_CF_CONNECTING_IP' => '203.0.113.7',
        ]));
    }

    public function testClientIpKeepsCloudflarePeerWithoutCloudflareHeader(): void
    {
        $this->assertSame('172.70.1.2', arm_client_ip([
            'HTTP_X_FORWARDED_FOR' => '172.70.1.2',
        ]));
    }

    public static function cloudflareRangeEdges(): array
    {
        return [
            'first of 173.245.48.0/20'           => ['173.245.48.0', true],
            'last of 173.245.48.0/20'            => ['173.245.63.255', true],
            'just past 173.245.48.0/20'          => ['173.245.64.0', false],
            'just before 162.158.0.0/15'         => ['162.157.255.255', false],
            'last of 162.158.0.0/15'             => ['162.159.255.255', true],
            'last of 2a06:98c0::/29'             => ['2a06:98c7:ffff::1', true],
            'just past 2a06:98c0::/29'           => ['2a06:98c8::1', false],
            'inside 2606:4700::/32'              => ['2606:4700:ffff::1', true],
            'just past 2606:4700::/32'           => ['2606:4701::1', false],
            'non-Cloudflare IPv4'                => ['8.8.8.8', false],
            'IPv4 sharing 2606:4700::/32 bytes'  => ['38.6.71.0', false],
            'IPv6 sharing 173.245.48.0/20 bytes' => ['adf5:3000::1', false],
            'not an IP'                          => ['unknown', false],
        ];
    }

    #[DataProvider('cloudflareRangeEdges')]
    public function testIpInRangesMatchesRangeEdges(string $ip, bool $expected): void
    {
        $this->assertSame($expected, arm_ip_in_ranges($ip, ARM_CLOUDFLARE_RANGES));
    }

    public function testValidSubmissionIsReturnedTrimmed(): void
    {
        $fields = arm_validate_submission([
            'name'             => '  Test Person  ',
            'email'            => '  test@example.com  ',
            'groupNames'       => 'Test Group',
            'socialMediaLinks' => 'https://example.com/group',
            'regions'          => 'London',
            'message'          => '  Hello  ',
        ]);

        $this->assertSame('Test Person', $fields['name']);
        $this->assertSame('test@example.com', $fields['email']);
        $this->assertSame('Hello', $fields['message']);
    }

    public function testMessageIsOptional(): void
    {
        $fields = $this->validFields();
        unset($fields['message']);

        $result = arm_validate_submission($fields);

        $this->assertNotNull($result);
        $this->assertSame('', $result['message']);
    }

    public static function requiredFields(): array
    {
        return [
            ['name'],
            ['email'],
            ['groupNames'],
            ['socialMediaLinks'],
            ['regions'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function testMissingRequiredFieldIsRejected(string $field): void
    {
        $fields = $this->validFields();
        unset($fields[$field]);

        $this->assertNull(arm_validate_submission($fields));
    }

    #[DataProvider('requiredFields')]
    public function testWhitespaceOnlyRequiredFieldIsRejected(string $field): void
    {
        $fields = $this->validFields();
        $fields[$field] = "  \t ";

        $this->assertNull(arm_validate_submission($fields));
    }

    public function testMalformedEmailIsRejected(): void
    {
        $fields = $this->validFields();
        $fields['email'] = 'not-an-email';

        $this->assertNull(arm_validate_submission($fields));
    }

    public function testHeaderInjectionInEmailIsRejected(): void
    {
        $fields = $this->validFields();
        $fields['email'] = "test@example.com\nBcc: victim@example.org";

        $this->assertNull(arm_validate_submission($fields));
    }

    public function testHtmlEscapesEveryField(): void
    {
        $html = arm_submission_html([
            'name'             => '<script>alert(1)</script>',
            'email'            => 'test@example.com',
            'groupNames'       => '"quoted"',
            'socialMediaLinks' => "'single'",
            'regions'          => 'Fish & Chips',
            'message'          => '<b>bold</b>',
        ]);

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<b>bold</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&quot;quoted&quot;', $html);
        $this->assertStringContainsString('&#039;single&#039;', $html);
        $this->assertStringContainsString('Fish &amp; Chips', $html);
    }

    public function testHtmlKeepsMessageLineBreaks(): void
    {
        $fields = $this->validFields();
        $fields['message'] = "first\nsecond";

        $this->assertStringContainsString('first<br />'."\n".'second', arm_submission_html($fields));
    }

    public function testHtmlPreservesUnicode(): void
    {
        $fields = $this->validFields();
        $fields['regions'] = 'Zürich, 東京';

        $this->assertStringContainsString('Zürich, 東京', arm_submission_html($fields));
    }
}
