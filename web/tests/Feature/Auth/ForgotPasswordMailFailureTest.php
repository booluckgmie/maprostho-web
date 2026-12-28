<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;

it('does not 500 when the reset e-mail cannot be sent', function () {
    $user = User::factory()->create();
    Notification::shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));
    $this->withoutExceptionHandling([]);

    $this->post('/forgot-password', ['email' => $user->email])
        ->assertRedirect()
        ->assertSessionHas('status');
});
