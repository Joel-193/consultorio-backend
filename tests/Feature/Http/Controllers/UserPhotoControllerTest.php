<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;

/** 1×1 PNG (the test environment has no GD to generate images). */
function tinyPng(string $name = 'foto.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='),
    );
}

/** Solid-colour PNG of the given size, built by hand (no GD available). */
function pngOfSize(int $width, int $height): UploadedFile
{
    $chunk = fn (string $type, string $data) => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    $rows = str_repeat("\0".str_repeat("\x40\xa0\xdc", $width), $height);
    $png = "\x89PNG\r\n\x1a\n"
        .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
        .$chunk('IDAT', gzcompress($rows))
        .$chunk('IEND', '');

    return UploadedFile::fake()->createWithContent('grande.png', $png);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('lets an admin upload the photo of another user as a data URI', function () {
    $user = User::factory()->medico()->create();
    Sanctum::actingAs($this->admin);

    $response = $this->post("/api/users/{$user->id}/photo", ['foto' => tinyPng()], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    expect($response->json('data.foto'))->toStartWith('data:image/png;base64,')
        ->and($user->fresh()->foto)->toBe($response->json('data.foto'));
});

it('lets any user upload their own photo', function () {
    $secretaria = User::factory()->secretaria()->create();
    Sanctum::actingAs($secretaria);

    $this->post("/api/users/{$secretaria->id}/photo", ['foto' => tinyPng()], ['Accept' => 'application/json'])->assertOk();

    expect($secretaria->fresh()->foto)->not->toBeNull();
});

it('returns 403 when a non-admin changes the photo of another user', function () {
    Sanctum::actingAs(User::factory()->secretaria()->create());

    $this->post("/api/users/{$this->admin->id}/photo", ['foto' => tinyPng()], ['Accept' => 'application/json'])->assertForbidden();
    $this->deleteJson("/api/users/{$this->admin->id}/photo")->assertForbidden();
});

it('returns 422 for a file that is not a PNG or JPG, or larger than 1 MB', function (UploadedFile $file) {
    Sanctum::actingAs($this->admin);

    $this->post("/api/users/{$this->admin->id}/photo", ['foto' => $file], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['foto']);
})->with([
    'gif' => fn () => UploadedFile::fake()->createWithContent('a.gif', base64_decode('R0lGODlhAQABAAAAACw=')),
    'pdf' => fn () => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
    'over 1 MB' => fn () => UploadedFile::fake()->create('a.jpg', 1100, 'image/jpeg'),
]);

it('returns 422 for an image larger than 512×512 (the SPA always sends 256×256)', function () {
    Sanctum::actingAs($this->admin);

    $this->post("/api/users/{$this->admin->id}/photo", ['foto' => pngOfSize(600, 300)], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['foto' => 'La imagen debe medir como máximo 512×512 píxeles.']);

    $this->post("/api/users/{$this->admin->id}/photo", ['foto' => pngOfSize(512, 512)], ['Accept' => 'application/json'])
        ->assertOk();
});

it('returns 422 when no file is sent', function () {
    Sanctum::actingAs($this->admin);

    $this->postJson("/api/users/{$this->admin->id}/photo")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['foto']);
});

it('removes the photo', function () {
    $this->admin->update(['foto' => 'data:image/png;base64,AAAA']);
    Sanctum::actingAs($this->admin);

    $this->deleteJson("/api/users/{$this->admin->id}/photo")
        ->assertOk()
        ->assertJsonPath('data.foto', null);

    expect($this->admin->fresh()->foto)->toBeNull();
});

it('includes the photo in /me and in the user list', function () {
    $this->admin->update(['foto' => 'data:image/png;base64,AAAA']);
    Sanctum::actingAs($this->admin);

    $this->getJson('/api/me')->assertJsonPath('data.foto', 'data:image/png;base64,AAAA');
    $this->getJson('/api/users')->assertJsonPath('data.0.foto', 'data:image/png;base64,AAAA');
});
