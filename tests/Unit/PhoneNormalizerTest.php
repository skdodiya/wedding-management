<?php

use App\Support\PhoneNormalizer;

test('phone numbers are normalized', function () {
    expect(PhoneNormalizer::normalize('+91 98989 89898'))->toBe('919898989898');
    expect(PhoneNormalizer::normalize('09898989898'))->toBe('919898989898');
    expect(PhoneNormalizer::normalize('9898989898'))->toBe('919898989898');
    expect(PhoneNormalizer::normalize('973-782-9204'))->toBe('19737829204');
    expect(PhoneNormalizer::normalize('+1 973-782-9204'))->toBe('19737829204');
});
