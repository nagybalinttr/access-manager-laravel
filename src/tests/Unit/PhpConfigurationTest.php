<?php

it('keeps the values of function arguments out of stack traces', function () {
    $save = function (string $password): never {
        throw new RuntimeException('Saving failed.');
    };

    try {
        $save('do-not-log-this');
    } catch (RuntimeException $exception) {
        $trace = $exception->getTraceAsString();
    }

    expect(ini_get('zend.exception_ignore_args'))->toBe('1')
        ->and($trace)->not->toContain('do-not-log-this');
});
