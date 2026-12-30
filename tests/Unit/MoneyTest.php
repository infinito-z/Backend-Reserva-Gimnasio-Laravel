<?php

use App\Support\Money;

it('convierte soles a céntimos exactos', function (string $soles, int $cents) {
    expect(Money::parse($soles))->toBe($cents);
})->with([['120', 12000], ['99.90', 9990], ['99,9', 9990], ['0.05', 5], ['1234.56', 123456], [' 19.99 ', 1999]]);

it('rechaza montos ambiguos', function (string $soles) {
    expect(fn () => Money::parse($soles))->toThrow(InvalidArgumentException::class);
})->with(['', '-5', '1,234.56', '1.234', '1e3', 'abc', '.50']);

it('escribe los céntimos como soles', function () {
    expect(Money::format(123405))->toBe('S/ 1,234.05')->and(Money::toInput(123405))->toBe('1234.05');
});
