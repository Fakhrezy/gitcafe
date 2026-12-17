<?php

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);

    // Registrasi gitcafe membuat akun staff + data karyawan, lalu diarahkan ke login (tanpa auto-login).
    $response = $this->post('/register', [
        'nama' => 'Test User',
        'umur' => 21,
        'jenis_kelamin' => 'Perempuan',
        'alamat' => 'Jl. Uji No. 1, Bandung',
        'posisi' => 'barista',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('login', absolute: false));
    $this->assertGuest();
    $user = \App\Models\User::where('email', 'test@example.com')->first();
    expect($user->hasRole('staff'))->toBeTrue()
        ->and(\App\Models\Karyawan::where('user_id', $user->id)->value('posisi'))->toBe('barista');
});
