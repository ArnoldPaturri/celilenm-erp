<?php

use Illuminate\Support\Facades\Storage;
use Webkul\Peru\Filament\Pages\SubirComprobante;
use Webkul\Security\Models\User;

beforeEach(function (): void {
    $this->actingAs(User::query()->findOrFail(1));
    Storage::fake('public');
});

it('descarta la misma imagen subida dos veces en el mismo lote', function (): void {
    Storage::disk('public')->put('test/a.png', 'mismo-contenido');
    Storage::disk('public')->put('test/b.png', 'mismo-contenido');
    Storage::disk('public')->put('test/c.jpg', 'otro-contenido');

    $pagina = new SubirComprobante;
    $metodo = new ReflectionMethod($pagina, 'sinDuplicados');
    $metodo->setAccessible(true);

    $resultado = $metodo->invoke($pagina, ['test/a.png', 'test/b.png', 'test/c.jpg']);

    expect($resultado)->toBe(['test/a.png', 'test/c.jpg']);
});
