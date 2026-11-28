<?php

use App\Models\Character;
use Database\Seeders\CatalogSeeder;
use Illuminate\Support\Facades\Artisan;

// Éles telepítéskor a katalógus csak üres adatbázisba töltődik: a CatalogSeeder minden futáskor felülírná az admin
// módosításait (például egy átnevezett állat újra létrejönne), ezért frissítéskor ezt a parancsot kell futtatni.
// On a production deploy the catalog is only seeded into an empty database: CatalogSeeder would overwrite the admin's
// changes on every run (a renamed animal would reappear), so this command is the one to run when updating.
Artisan::command('catalog:install', function () {
    if (Character::exists()) {
        $this->info('A katalógus már létezik, kihagyva. / Catalog already exists, skipped.');

        return;
    }
    $this->call('db:seed', ['--class' => CatalogSeeder::class, '--force' => true]);
})->purpose('Seed the catalog only when the database has no characters yet');
