<?php

require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

use Illuminate\Support\Facades\Storage;
use Webkul\Chatter\Models\Attachment;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Company;

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
    Storage::fake('local');
    Storage::fake('public');
});

it('sirve un adjunto privado por ruta autenticada', function (): void {
    $companyId = Company::query()->value('id');
    $usuario = User::withoutEvents(fn (): User => User::factory()->create([
        'default_company_id' => $companyId,
    ]));
    $usuario->forceFill(['default_company_id' => $companyId])->save();
    $usuario->allowedCompanies()->sync([$companyId]);
    $usuario->refresh();

    Storage::disk('local')->put('peru/comprobantes/ventas/test.pdf', 'contenido');

    $adjunto = Attachment::query()->create([
        'company_id'         => $companyId,
        'creator_id'         => $usuario->id,
        'file_size'          => 9,
        'name'               => 'test.pdf',
        'file_path'          => 'peru/comprobantes/ventas/test.pdf',
        'original_file_name' => 'test.pdf',
        'mime_type'          => 'application/pdf',
    ]);

    expect($adjunto->url)->toBe(route('chatter.adjuntos.ver', $adjunto));

    $this->actingAs($usuario)
        ->get(route('chatter.adjuntos.ver', $adjunto))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('pide iniciar sesion para ver un adjunto privado', function (): void {
    $companyId = Company::query()->value('id');
    $usuario = User::withoutEvents(fn (): User => User::factory()->create([
        'default_company_id' => $companyId,
    ]));
    $usuario->forceFill(['default_company_id' => $companyId])->save();
    $usuario->allowedCompanies()->sync([$companyId]);
    $usuario->refresh();

    Storage::disk('local')->put('peru/comprobantes/ventas/test2.pdf', 'contenido');

    $adjunto = Attachment::query()->create([
        'company_id'         => $companyId,
        'creator_id'         => $usuario->id,
        'file_size'          => 9,
        'name'               => 'test2.pdf',
        'file_path'          => 'peru/comprobantes/ventas/test2.pdf',
        'original_file_name' => 'test2.pdf',
        'mime_type'          => 'application/pdf',
    ]);

    $this->get(route('chatter.adjuntos.ver', $adjunto))->assertRedirectContains('login');
});

it('mantiene la URL publica para adjuntos en el disco publico', function (): void {
    $companyId = Company::query()->value('id');
    $usuario = User::withoutEvents(fn (): User => User::factory()->create([
        'default_company_id' => $companyId,
    ]));
    $usuario->forceFill(['default_company_id' => $companyId])->save();
    $usuario->allowedCompanies()->sync([$companyId]);
    $usuario->refresh();

    Storage::disk('public')->put('adjuntos/publico.pdf', 'contenido');

    $adjunto = Attachment::query()->create([
        'company_id'         => $companyId,
        'creator_id'         => $usuario->id,
        'file_size'          => 9,
        'name'               => 'publico.pdf',
        'file_path'          => 'adjuntos/publico.pdf',
        'original_file_name' => 'publico.pdf',
        'mime_type'          => 'application/pdf',
    ]);

    expect($adjunto->url)->toContain('/storage/adjuntos/publico.pdf');
});
