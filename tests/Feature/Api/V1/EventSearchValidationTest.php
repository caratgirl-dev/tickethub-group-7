<?php

it('refuse une recherche de moins de 3 caractères', function () {
    $this->getJson('/api/v1/events?q=ja')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('q');
});
