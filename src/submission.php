<?php

// The decision-making behind the group-submission endpoint, kept apart from
// the request handling in public/mail.php so it can be tested directly.

// https://www.cloudflare.com/ips/
const ARM_CLOUDFLARE_RANGES = [
    '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
    '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
    '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
    '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
    '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
    '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
];

/**
 * Resolve the IP the rate limiter keys on.
 *
 * Traefik appends the real peer to X-Forwarded-For, so the last entry is the
 * one a client cannot spoof by sending a header of its own. Behind Cloudflare
 * that peer is a Cloudflare edge shared by many visitors, so CF-Connecting-IP
 * is used instead, but only then: the origin is also reachable directly, where
 * a client could send any CF-Connecting-IP it likes.
 */
function arm_client_ip(array $server): string
{
    $peer = $server['REMOTE_ADDR'] ?? 'unknown';

    if (isset($server['HTTP_X_FORWARDED_FOR'])) {
        $parts = array_map('trim', explode(',', $server['HTTP_X_FORWARDED_FOR']));
        $peer = end($parts);
    }

    if (isset($server['HTTP_CF_CONNECTING_IP']) && arm_ip_in_ranges($peer, ARM_CLOUDFLARE_RANGES)) {
        return trim($server['HTTP_CF_CONNECTING_IP']);
    }

    return $peer;
}

/**
 * Whether an IPv4 or IPv6 address falls inside any of the given CIDR ranges.
 */
function arm_ip_in_ranges(string $ip, array $ranges): bool
{
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }

    $address = inet_pton($ip);

    foreach ($ranges as $range) {
        [$subnet, $prefixLength] = explode('/', $range);
        $network = inet_pton($subnet);
        $prefixLength = (int) $prefixLength;

        if (strlen($network) !== strlen($address)) {
            continue;
        }

        $wholeBytes = intdiv($prefixLength, 8);
        if (substr($address, 0, $wholeBytes) !== substr($network, 0, $wholeBytes)) {
            continue;
        }

        $remainingBits = $prefixLength % 8;
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xff << (8 - $remainingBits)) & 0xff;
        if (((ord($address[$wholeBytes]) ^ ord($network[$wholeBytes])) & $mask) === 0) {
            return true;
        }
    }

    return false;
}

/**
 * Trim the submitted fields and validate the required ones. Returns the
 * cleaned values, or null when the submission is incomplete.
 */
function arm_validate_submission(array $post): ?array
{
    $fields = [];
    foreach (['name', 'email', 'groupNames', 'socialMediaLinks', 'regions', 'message'] as $key) {
        $fields[$key] = trim($post[$key] ?? '');
    }

    $email = filter_var($fields['email'], FILTER_VALIDATE_EMAIL);

    if ($email === false
        || $fields['name'] === ''
        || $fields['groupNames'] === ''
        || $fields['socialMediaLinks'] === ''
        || $fields['regions'] === '') {
        return null;
    }

    $fields['email'] = $email;

    return $fields;
}

/**
 * Build the HTML body, escaping every user-supplied value.
 */
function arm_submission_html(array $fields): string
{
    $escape = fn ($value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

    return '<b>Name</b>: '.$escape($fields['name']).'<br>'
        .'<b>Email</b>: '.$escape($fields['email']).'<br>'
        .'<b>Group Name(s)</b>: '.$escape($fields['groupNames']).'<br>'
        .'<b>Social Media Link(s)</b>: '.$escape($fields['socialMediaLinks']).'<br>'
        .'<b>City/Region(s)</b>: '.$escape($fields['regions']).'<br>'
        .'<b>Message</b>: '.nl2br($escape($fields['message'])).'<br>';
}
