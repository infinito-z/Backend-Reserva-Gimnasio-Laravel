<?php

it('responde healthy con la hora en UTC', function () {
    $this->travelTo('2027-03-01 14:00:00');

    $this->getJson('/health')
        ->assertOk()
        ->assertExactJson(['status' => 'healthy', 'timestamp' => '2027-03-01T14:00:00.000000Z']);
});

it('permite el origen del frontend', function () {
    $this->getJson('/health', ['Origin' => 'http://localhost:5173'])
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
});

it('no autoriza otros orígenes', function () {
    $response = $this->getJson('/health', ['Origin' => 'http://otro-sitio.test']);

    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBeIn(['*', 'http://otro-sitio.test']);
});
