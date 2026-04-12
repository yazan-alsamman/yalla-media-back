<?php

namespace App\Providers;

use App\Events\CampaignActivated;
use App\Events\CampaignCreated;
use App\Events\CampaignLinked;
use App\Events\TaskCompleted;
use App\Events\TopUpApproved;
use App\Events\TopUpRequested;
use App\Jobs\NotifyJobPermanentlyFailedJob;
use App\Listeners\CampaignActivatedListener;
use App\Listeners\CampaignCreatedListener;
use App\Listeners\CampaignLinkedListener;
use App\Listeners\TaskCompletedListener;
use App\Listeners\TopUpApprovedListener;
use App\Listeners\TopUpRequestedListener;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Event::listen(CampaignCreated::class, CampaignCreatedListener::class);
        Event::listen(CampaignLinked::class, CampaignLinkedListener::class);
        Event::listen(CampaignActivated::class, CampaignActivatedListener::class);
        Event::listen(TopUpRequested::class, TopUpRequestedListener::class);
        Event::listen(TopUpApproved::class, TopUpApprovedListener::class);
        Event::listen(TaskCompleted::class, TaskCompletedListener::class);

        Queue::failing(function (JobFailed $event): void {
            $name = $event->job->resolveName();
            if (str_contains($name, 'NotifyJobPermanentlyFailedJob')) {
                return;
            }

            NotifyJobPermanentlyFailedJob::dispatch(
                class_basename($name),
                Str::limit((string) $event->exception->getMessage(), 500),
                $event->connectionName,
                $event->job->getQueue()
            );
        });
    }
}
