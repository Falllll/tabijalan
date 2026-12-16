<?php

declare(strict_types=1);

use App\Shared\Webhooks\WebhookSignature;

const SIG_SECRET = 'whsec_test_secret';
const SIG_BODY = '{"id":"evt_1","type":"plan.risk_changed"}';

it('signs "t.body" with HMAC-SHA256 and verifies it', function (): void {
    $header = WebhookSignature::header(SIG_SECRET, SIG_BODY, 1_800_000_000);

    expect($header)->toBe('t=1800000000,v1='.hash_hmac('sha256', '1800000000.'.SIG_BODY, SIG_SECRET))
        ->and(WebhookSignature::verify($header, SIG_BODY, SIG_SECRET, 1_800_000_000))->toBeTrue()
        ->and(WebhookSignature::verify($header, SIG_BODY, SIG_SECRET, 1_800_000_000 + 300))->toBeTrue();
});

it('rejects a changed body, a wrong secret and a changed timestamp', function (): void {
    $header = WebhookSignature::header(SIG_SECRET, SIG_BODY, 1_800_000_000);
    $forgedTime = str_replace('t=1800000000', 't=1800000100', $header);

    expect(WebhookSignature::verify($header, SIG_BODY.' ', SIG_SECRET, 1_800_000_000))->toBeFalse()
        ->and(WebhookSignature::verify($header, SIG_BODY, 'whsec_other', 1_800_000_000))->toBeFalse()
        ->and(WebhookSignature::verify($forgedTime, SIG_BODY, SIG_SECRET, 1_800_000_100))->toBeFalse();
});

it('rejects signatures outside the tolerance window, in both directions', function (): void {
    $header = WebhookSignature::header(SIG_SECRET, SIG_BODY, 1_800_000_000);

    expect(WebhookSignature::verify($header, SIG_BODY, SIG_SECRET, 1_800_000_301))->toBeFalse()
        ->and(WebhookSignature::verify($header, SIG_BODY, SIG_SECRET, 1_799_999_699))->toBeFalse()
        ->and(WebhookSignature::verify($header, SIG_BODY, SIG_SECRET, 1_800_000_500, 600))->toBeTrue();
});

it('accepts any matching v1 (secret rotation) and rejects malformed headers', function (): void {
    $good = hash_hmac('sha256', '1800000000.'.SIG_BODY, SIG_SECRET);

    expect(WebhookSignature::verify("t=1800000000,v1=deadbeef,v1={$good}", SIG_BODY, SIG_SECRET, 1_800_000_000))->toBeTrue();

    foreach (['', 'v1='.$good, 't=1800000000', 't=abc,v1='.$good, 't=1800000000,v2='.$good, 'garbage'] as $header) {
        expect(WebhookSignature::verify($header, SIG_BODY, SIG_SECRET, 1_800_000_000))->toBeFalse("accepted: {$header}");
    }
});
