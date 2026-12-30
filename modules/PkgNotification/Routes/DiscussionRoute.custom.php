<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgNotification\Controllers\DiscussionController;

Route::middleware('auth')
    ->prefix('/admin/PkgNotification')
    ->group(function () {
        Route::get('discussions/workspace', [DiscussionController::class, 'workspace'])
            ->name('discussions.workspace');

        Route::post('discussions/contextual', [DiscussionController::class, 'storeContextual'])
            ->name('discussions.storeContextual');

        Route::patch('discussions/{discussion}/statut', [DiscussionController::class, 'updateStatut'])
            ->whereNumber('discussion')
            ->name('discussions.updateStatut');

        Route::get('discussions/{discussion}/messages', [DiscussionController::class, 'messagesIndex'])
            ->whereNumber('discussion')
            ->name('discussions.messages.index');

        Route::post('discussions/{discussion}/messages/typing', [DiscussionController::class, 'messagesTyping'])
            ->whereNumber('discussion')
            ->name('discussions.messages.typing');

        Route::post('discussions/{discussion}/messages', [DiscussionController::class, 'messagesStore'])
            ->whereNumber('discussion')
            ->name('discussions.messages.store');

        Route::patch('discussions/{discussion}/messages/{message}', [DiscussionController::class, 'messagesUpdate'])
            ->whereNumber('discussion')
            ->whereNumber('message')
            ->name('discussions.messages.update');

        Route::delete('discussions/{discussion}/messages/{message}', [DiscussionController::class, 'messagesDestroy'])
            ->whereNumber('discussion')
            ->whereNumber('message')
            ->name('discussions.messages.destroy');
    });
