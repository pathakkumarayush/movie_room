<?php

use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\ParticipantController;
use App\Http\Controllers\Api\PlaybackController;
use App\Http\Controllers\Api\RoomApiController;
use Illuminate\Support\Facades\Route;

Route::post('/rooms', [RoomApiController::class, 'store'])
    ->middleware('auth')
    ->name('api.rooms.store');

Route::post('/rooms/{slug}/join', [ParticipantController::class, 'join'])
    ->middleware('throttle:join')
    ->name('api.rooms.join');

Route::post('/rooms/{slug}/request-access', [ParticipantController::class, 'requestAccess'])
    ->middleware('throttle:join')
    ->name('api.rooms.request-access');

Route::middleware('room.participant')->group(function () {
    Route::post('/rooms/{slug}/leave', [ParticipantController::class, 'leave'])
        ->name('api.rooms.leave');
});

Route::middleware('room.participant:approved')->group(function () {
    Route::get('/rooms/{slug}', [RoomApiController::class, 'show'])
        ->name('api.rooms.show');
    Route::patch('/rooms/{slug}/settings', [RoomApiController::class, 'updateSettings'])
        ->middleware('auth')
        ->name('api.rooms.settings');
    Route::post('/rooms/{slug}/end', [RoomApiController::class, 'end'])
        ->middleware('auth')
        ->name('api.rooms.end');

    Route::get('/rooms/{slug}/participants', [ParticipantController::class, 'index'])
        ->name('api.participants.index');
    Route::post('/rooms/{slug}/participants/{participantId}/approve', [ParticipantController::class, 'approve'])
        ->middleware('auth')
        ->name('api.participants.approve');
    Route::post('/rooms/{slug}/participants/{participantId}/reject', [ParticipantController::class, 'reject'])
        ->middleware('auth')
        ->name('api.participants.reject');
    Route::post('/rooms/{slug}/participants/{participantId}/mute', [ParticipantController::class, 'mute'])
        ->middleware('auth')
        ->name('api.participants.mute');
    Route::post('/rooms/{slug}/participants/{participantId}/unmute', [ParticipantController::class, 'unmute'])
        ->middleware('auth')
        ->name('api.participants.unmute');

    Route::get('/rooms/{slug}/playback', [PlaybackController::class, 'show'])
        ->name('api.playback.show');
    Route::post('/rooms/{slug}/playback/play', [PlaybackController::class, 'play'])
        ->middleware('auth')
        ->name('api.playback.play');
    Route::post('/rooms/{slug}/playback/pause', [PlaybackController::class, 'pause'])
        ->middleware('auth')
        ->name('api.playback.pause');
    Route::post('/rooms/{slug}/playback/stop', [PlaybackController::class, 'stop'])
        ->middleware('auth')
        ->name('api.playback.stop');
    Route::post('/rooms/{slug}/playback/seek', [PlaybackController::class, 'seek'])
        ->middleware('auth')
        ->name('api.playback.seek');

    Route::get('/rooms/{slug}/messages', [ChatController::class, 'index'])
        ->name('api.chat.index');
    Route::post('/rooms/{slug}/messages', [ChatController::class, 'store'])
        ->middleware('throttle:chat')
        ->name('api.chat.store');
    Route::delete('/rooms/{slug}/messages/{messageId}', [ChatController::class, 'destroy'])
        ->middleware('auth')
        ->name('api.chat.destroy');
    Route::post('/rooms/{slug}/chat/enable', [ChatController::class, 'enable'])
        ->middleware('auth')
        ->name('api.chat.enable');
    Route::post('/rooms/{slug}/chat/disable', [ChatController::class, 'disable'])
        ->middleware('auth')
        ->name('api.chat.disable');
});
