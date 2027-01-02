<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Polis\Plugin\Contact\Http\Controllers\ContactController;

/*
|--------------------------------------------------------------------------
| Contact plugin routes
|--------------------------------------------------------------------------
|
| Loaded by the polis-laravel PluginManager under the prefix + middleware the
| plugin declares in ContactPlugin::register() (default prefix "contact",
| middleware "api-v1").
|
| {contact} binds the plugin's Contact model by route-model binding; the
| controller then verifies the bound contact belongs to the resolved owner.
|
*/

Route::get('contacts', [ContactController::class, 'index'])->name('contact.contacts.index');
Route::post('contacts', [ContactController::class, 'store'])->name('contact.contacts.store');
Route::get('contacts/{contact}', [ContactController::class, 'show'])->name('contact.contacts.show');
Route::patch('contacts/{contact}', [ContactController::class, 'update'])->name('contact.contacts.update');
Route::delete('contacts/{contact}', [ContactController::class, 'destroy'])->name('contact.contacts.destroy');

Route::post('contacts/{contact}/links', [ContactController::class, 'attachLink'])->name('contact.contacts.links.attach');
Route::delete('contacts/{contact}/links', [ContactController::class, 'detachLink'])->name('contact.contacts.links.detach');

Route::get('links', [ContactController::class, 'linksByLinkable'])->name('contact.links');
