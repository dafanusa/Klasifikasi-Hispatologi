<?php

use App\Services\InferenceServer;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;

Event::listen(CommandStarting::class, function (CommandStarting $event) {
    if ($event->command === 'serve' && config('inference.driver') === 'server' && config('inference.autostart')) {
        app(InferenceServer::class)->start($event->output);
    }
});
