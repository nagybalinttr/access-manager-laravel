<?php

use App\Shared\Database\LikePattern;

it('builds a pattern that matches values containing the text', function (string $value, string $expected) {
    expect(LikePattern::contains($value))->toBe($expected);
})->with([
    'plain text' => ['mail', '%mail%'],
    'percent' => ['100%', '%100\%%'],
    'underscore' => ['my_', '%my\_%'],
    'backslash' => ['a\b', '%a\\\\b%'],
]);
