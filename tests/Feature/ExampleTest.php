<?php

test('the application root redirects to the public book catalogue', function () {
    $this->get('/')
        ->assertRedirect(route('books.index'));
});
