<?php

use App\Models\Campaign;

it('does not mark discovery fields as mandatory and shows vanity permanence notice when creating a world', function () {
    $this->asUser()->withCampaign();

    $response = $this->get(route('start'));

    $response->assertSuccessful()
        ->assertSee(__('campaigns/vanity.forever', ['docs' => '']), false);

    $html = $response->getContent();

    expect($html)
        ->toMatch('/field-name[^>]*>.*?class="[^"]*\brequired\b/s')
        ->not->toMatch('/field-locale[^>]*>.*?class="[^"]*\brequired\b[^"]*">.*?field-systems/s')
        ->not->toMatch('/field-systems[^>]*>.*?class="[^"]*\brequired\b[^"]*">.*?field-genre/s')
        ->not->toMatch('/field-genre[^>]*>.*?class="[^"]*\brequired\b/s');
});

it('does not mark discovery fields as mandatory and shows vanity permanence notice when editing a world', function () {
    $this->asUser()->withCampaign();
    $campaign = Campaign::first();
    $campaign->slug = (string) $campaign->id;
    $campaign->saveQuietly();

    $response = $this->get(route('campaigns.edit', $campaign));

    $response->assertSuccessful()
        ->assertSee(__('campaigns/vanity.forever', ['docs' => '']), false);

    $html = $response->getContent();

    expect($html)
        ->toMatch('/field-name[^>]*>.*?class="[^"]*\brequired\b/s')
        ->not->toMatch('/field-locale[^>]*>.*?class="[^"]*\brequired\b[^"]*">.*?field-systems/s')
        ->not->toMatch('/field-systems[^>]*>.*?class="[^"]*\brequired\b[^"]*">.*?field-genre/s')
        ->not->toMatch('/field-genre[^>]*>.*?class="[^"]*\brequired\b/s');
});
