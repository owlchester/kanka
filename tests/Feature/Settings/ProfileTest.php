<?php

it('strips html tags from the name when updating profile settings', function () {
    $this->asUser();
    $user = auth()->user();

    $this->patch(route('settings.profile-process'), [
        'name' => '<script>alert(1)</script>Evil',
        'has_last_login_sharing' => 0,
    ])->assertRedirect();

    expect($user->fresh()->name)->toBe('alert(1)Evil');
});

it('does not break the name field out of its attribute when the name has a quote', function () {
    $this->asUser();
    $user = auth()->user();
    $user->update(['name' => 'John "The Rock" Doe']);

    $this->get(route('settings.profile'))
        ->assertOk()
        ->assertDontSee(['name="profile[cover]"', 'images/onboarding/'], false)
        ->assertSee('name="name" maxlength="191"', false)
        ->assertSee('value="John &quot;The Rock&quot; Doe"', false)
        ->assertDontSee('value="John "The Rock" Doe"', false);
});

it('crops the profile sidebar avatar to 240x144 to match the sidebar header area', function () {
    config([
        'thumbor.key' => 'local',
        'thumbor.url' => 'https://th.local/',
    ]);

    $this->asUser();
    auth()->user()->forceFill(['avatar' => 'avatars/test.jpg'])->save();

    $this->get(route('settings.profile'))
        ->assertOk()
        ->assertSee('240x144/smart/', false)
        ->assertDontSee('240x208', false);
});

it('saves the activity preference separately from other privacy settings', function () {
    $this->asUser();
    $user = auth()->user();
    $user->saveProfile(['bio' => 'Existing bio', 'hide_subscription' => true])->save();

    $this->patch(route('settings.profile-process'), [
        'name' => $user->name,
        'profile' => ['show_activity' => 1],
        'has_last_login_sharing' => 0,
    ])->assertRedirect(route('settings.profile'))->assertSessionHasNoErrors();

    expect($user->fresh()->profile)->toMatchArray([
        'show_activity' => true, 'bio' => 'Existing bio', 'hide_subscription' => true,
    ]);
    $this->patch(route('settings.profile-process'), [
        'name' => $user->name,
        'profile' => ['show_activity' => 0],
        'has_last_login_sharing' => 1,
    ])->assertSessionHasNoErrors();

    expect($user->fresh()->profile)->not->toHaveKey('show_activity')
        ->and((bool) $user->fresh()->has_last_login_sharing)->toBeTrue();
});

it('rejects invalid activity preferences', function () {
    $this->asUser()->patch(route('settings.profile-process'), [
        'name' => 'Author',
        'profile' => ['show_activity' => 'yes'],
    ])->assertSessionHasErrors(['profile.show_activity']);
});
