<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CircleController;
use App\Http\Controllers\DrawController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\GiftListController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\PurchasesController;
use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Connexion par lien magique, inscription
Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/connexion', [AuthController::class, 'sendLink'])->name('login.send');
    Route::get('/inscription', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/inscription', [AuthController::class, 'register'])->name('register.store');
});
Route::get('/connexion/lien', [AuthController::class, 'showLink'])->name('login.link');
Route::post('/connexion/lien', [AuthController::class, 'login'])->name('login.do');
Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Invitations (le lien connecte aussi la personne invitée)
Route::get('/invitation/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::post('/invitation/{token}', [InvitationController::class, 'accept'])->name('invitations.accept');

// Invités sans compte (mariage, crémaillère) : le lien de l'événement, puis un lien personnel par réservation.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/invites/{token}', [GuestController::class, 'show'])->name('guests.show');
    Route::post('/invites/{token}/envies/{item}', [GuestController::class, 'reserve'])->name('guests.reserve')->middleware('throttle:10,1');
    Route::get('/invites/{token}/ma-reservation/{key}', [GuestController::class, 'mine'])->name('guests.mine');
    Route::delete('/invites/{token}/ma-reservation/{key}', [GuestController::class, 'cancel'])->name('guests.cancel');
});

Route::middleware('auth')->group(function () {
    Route::post('/notifications/lues', [HomeController::class, 'readNotifications'])->name('notifications.read');
    Route::post('/preferences', [HomeController::class, 'preferences'])->name('preferences');

    // Cercles
    Route::get('/cercles', [CircleController::class, 'index'])->name('circles.index');
    Route::get('/cercles/nouveau', [CircleController::class, 'create'])->name('circles.create');
    Route::post('/cercles', [CircleController::class, 'store'])->name('circles.store');
    Route::get('/cercles/{circle}', [CircleController::class, 'show'])->name('circles.show');
    Route::patch('/cercles/{circle}', [CircleController::class, 'update'])->name('circles.update');
    Route::post('/cercles/{circle}/invitations', [CircleController::class, 'invite'])->name('circles.invite');
    Route::delete('/cercles/{circle}/invitations/{invitation}', [CircleController::class, 'cancelInvitation'])->name('circles.invitations.cancel');
    Route::post('/cercles/{circle}/enfants', [CircleController::class, 'addChild'])->name('circles.children.store');
    Route::post('/cercles/{circle}/enfants/existant', [CircleController::class, 'attachChild'])->name('circles.children.attach');
    Route::post('/cercles/{circle}/enfants/{child}/parents', [CircleController::class, 'addGuardian'])->name('circles.children.guardian');
    Route::post('/cercles/{circle}/membres/{member}/organisateur', [CircleController::class, 'toggleOrganizer'])->name('circles.members.organizer');
    Route::post('/cercles/{circle}/membres/{member}/qui-offre-quoi', [CircleController::class, 'toggleReservationsRight'])->name('circles.members.right');
    Route::delete('/cercles/{circle}/membres/{member}', [CircleController::class, 'removeMember'])->name('circles.members.remove');

    // Événements et listes
    Route::get('/evenements/nouveau', [EventController::class, 'create'])->name('events.create');
    Route::post('/evenements', [EventController::class, 'store'])->name('events.store');
    Route::get('/evenements/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/evenements/{event}/modifier', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/evenements/{event}', [EventController::class, 'update'])->name('events.update');
    Route::post('/evenements/{event}/archiver', [EventController::class, 'archive'])->name('events.archive');
    Route::post('/evenements/{event}/tirage', [DrawController::class, 'draw'])->name('events.draw');
    Route::post('/evenements/{event}/tirage/decouvrir', [DrawController::class, 'reveal'])->name('events.reveal');
    Route::post('/evenements/{event}/invites', [GuestController::class, 'toggleLink'])->name('events.guests');
    Route::get('/evenements/{event}/ma-liste', [GiftListController::class, 'mine'])->name('lists.mine');
    Route::get('/evenements/{event}/listes/{owner}', [GiftListController::class, 'show'])->name('lists.show');
    Route::post('/listes/{list}/publication', [GiftListController::class, 'publish'])->name('lists.publish');
    Route::get('/listes/{list}/piocher', [GiftListController::class, 'pick'])->name('lists.pick');
    Route::post('/listes/{list}/piocher', [GiftListController::class, 'copyPicked'])->name('lists.pick.store');

    // Envies et idées secrètes
    Route::get('/listes/{list}/envies/nouvelle', [ItemController::class, 'create'])->name('items.create');
    Route::post('/listes/{list}/envies', [ItemController::class, 'store'])->name('items.store');
    Route::get('/envies/{item}/modifier', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/envies/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/envies/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
    Route::get('/apercu', PreviewController::class)->name('preview')->middleware('throttle:30,1');

    // Réservations
    Route::post('/envies/{item}/reserver', [ReservationController::class, 'reserve'])->name('items.reserve');
    Route::post('/envies/{item}/liberer', [ReservationController::class, 'release'])->name('items.release');
    Route::post('/envies/{item}/complet', [ReservationController::class, 'toggleGroup'])->name('items.group');
    Route::post('/reservations/{reservation}/verse', [ReservationController::class, 'togglePaid'])->name('reservations.paid');
    Route::post('/reservations/{reservation}/achete', [ReservationController::class, 'togglePurchased'])->name('reservations.purchased');
    Route::get('/mes-achats', PurchasesController::class)->name('purchases');
});
