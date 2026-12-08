<?php
// [A] Premier "Hello" pour vérifier que Flight fonctionne
Flight::route('GET /', function () {
    echo 'Hello Flight ! La boutique est en route.';
});
