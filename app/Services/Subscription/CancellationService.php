<?php

namespace App\Services\Subscription;

use App\Enums\UserAction;
use App\Exceptions\TranslatableException;
use App\Facades\UserLogger;
use App\Http\Requests\SubscriptionCancel;
use App\Jobs\Emails\SubscriptionCancelEmailJob;
use App\Jobs\SubscriptionEndJob;
use App\Models\SubscriptionCancellation;
use App\Traits\UserAware;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Laravel\Cashier\Subscription;

class CancellationService
{
    use UserAware;

    protected SubscriptionCancel $request;

    protected bool $webhook = false;

    public function request(SubscriptionCancel $request): self
    {
        $this->request = $request;

        return $this;
    }

    public function cancel(): void
    {
        try {
            Cache::lock('subscription:cancel:' . $this->user->id, 30)->block(15, function (): void {
                $this->user->unsetRelation('subscriptions');

                if (! $this->user->subscribed('kanka')) {
                    throw new TranslatableException('subscription/cancellation.errors.not_subscribed');
                }

                /** @var Subscription $subscription */
                $subscription = $this->user->subscription('kanka');

                if ($subscription->canceled()) {
                    return;
                }

                try {
                    $this->cancelSubscription($subscription);
                    if ($subscription->getAttribute('paused_until') !== null) {
                        $subscription->forceFill(['paused_until' => null])->save();
                    }
                } catch (\Exception $e) {
                    if (app()->isLocal()) {
                        // On local machines, subs get dropped from stripe and it causes issues
                        $subscription->delete();
                    } else {
                        throw $e;
                    }
                }

                app(YearlyNudgeService::class)->user($this->user)->forgetCache();

                UserLogger::user($this->user)->log(UserAction::subCancel);
                if ($this->webhook) {
                    return;
                }
                $cancellation = SubscriptionCancellation::create([
                    'user_id' => $this->user->id,
                    'reason' => $this->request->reason,
                    'secondary' => $this->request->reason_secondary,
                    'custom' => $this->request->reason_custom,
                    'tier' => $this->user->pledge ?? 'Owlbear',
                    'duration' => $subscription->created_at->diffInDays(Carbon::now()),
                ]);

                // Anything that can fail, send to a queue
                SubscriptionCancelEmailJob::dispatch($cancellation);

                // Dispatch the job when the subscription actually ends
                SubscriptionEndJob::dispatch($this->user)
                    ->delay(
                        $subscription->ends_at
                    );
            });
        } catch (LockTimeoutException) {
            return;
        }
    }

    protected function cancelSubscription(Subscription $subscription): void
    {
        $subscription->cancel();
    }
}
