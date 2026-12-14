<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Webkul\Peru\Services\RegistroCompraService;

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

it('normaliza la serie y el numero de la referencia', function (mixed $entrada, ?string $esperado): void {
    expect(RegistroCompraService::normalizarReferencia($entrada))->toBe($esperado);
})->with([
    ['F008-00005526', 'F008-5526'],
    ['B001-000012', 'B001-12'],
    ['E001-0000001', 'E001-1'],
    ['  abc-00123 ', 'ABC-123'],
    ['123-00456', '123-456'],
    ['XYZ', 'XYZ'],
    ['', null],
    [null, null],
]);
