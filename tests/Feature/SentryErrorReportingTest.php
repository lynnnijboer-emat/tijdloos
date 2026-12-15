<?php

use Sentry\ClientBuilder;
use Sentry\Event;
use Sentry\Options;
use Sentry\SentrySdk;
use Sentry\State\Hub;
use Sentry\State\HubInterface;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;

/**
 * @return array{hub: HubInterface, events: ArrayObject<int, Event>}
 */
function fakeSentryHub(): array
{
    /** @var ArrayObject<int, Event> $events */
    $events = new ArrayObject;

    $transport = new class($events) implements TransportInterface
    {
        /**
         * @param  ArrayObject<int, Event>  $events
         */
        public function __construct(private ArrayObject $events) {}

        public function send(Event $event): Result
        {
            $this->events->append($event);

            return new Result(ResultStatus::success(), $event);
        }

        public function close(?int $timeout = null): Result
        {
            return new Result(ResultStatus::success());
        }
    };

    $client = (new ClientBuilder(new Options(['dsn' => 'https://public@sentry.example.com/1'])))
        ->setTransport($transport)
        ->getClient();

    return ['hub' => new Hub($client), 'events' => $events];
}

it('reports exceptions to sentry through the exception handler', function () {
    ['hub' => $hub, 'events' => $events] = fakeSentryHub();
    SentrySdk::setCurrentHub($hub);
    $this->app->instance(HubInterface::class, $hub);

    report(new RuntimeException('Something went boom'));

    expect($events)->toHaveCount(1)
        ->and($events[0]->getExceptions()[0]->getValue())->toBe('Something went boom');
});
