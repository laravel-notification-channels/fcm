<?php

namespace NotificationChannels\Fcm\Test;

use Kreait\Firebase\Contract\Messaging;
use Mockery;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification;
use PHPUnit\Framework\TestCase;

class FcmMessageTest extends TestCase
{
    public function test_it_can_be_instantiated(): void
    {
        $message = new FcmMessage(name: 'name');

        $this->assertInstanceOf(FcmMessage::class, $message);

        $this->assertEquals('name', $message->name);
    }

    public function test_it_can_be_created(): void
    {
        $message = FcmMessage::create(name: 'name');

        $this->assertInstanceOf(FcmMessage::class, $message);

        $this->assertEquals('name', $message->name);
    }

    public function test_it_can_set_name(): void
    {
        $message = FcmMessage::create()->name('name');

        $this->assertEquals(['name' => 'name'], $message->toArray());
    }

    public function test_it_can_set_token(): void
    {
        $message = FcmMessage::create()->token('token');

        $this->assertEquals(['token' => 'token'], $message->toArray());
    }

    public function test_it_can_set_topic(): void
    {
        $message = FcmMessage::create()->topic('topic');

        $this->assertEquals(['topic' => 'topic'], $message->toArray());
    }

    public function test_it_can_set_condition(): void
    {
        $message = FcmMessage::create()->condition('condition');

        $this->assertEquals(['condition' => 'condition'], $message->toArray());
    }

    public function test_it_can_set_data(): void
    {
        $message = FcmMessage::create()->data(['a' => 'b']);

        $this->assertEquals(['data' => ['a' => 'b']], $message->toArray());
    }

    public function test_it_throws_exception_on_invalid_data(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        FcmMessage::create()->data(['a' => 1]);
    }

    public function test_it_can_set_custom_attributes(): void
    {
        $message = FcmMessage::create()
            ->name('name')
            ->custom([
                'notification' => [
                    'title' => 'title',
                ],
            ]);

        $expected = [
            'name' => 'name',
            'notification' => [
                'title' => 'title',
            ],
        ];

        $this->assertEquals($expected, $message->toArray());
    }

    public function test_it_can_set_notification(): void
    {
        $notification = Notification::create()->title('title');

        $message = FcmMessage::create()->notification($notification);

        $this->assertEquals([
            'notification' => ['title' => 'title'],
        ], $message->toArray());
    }

    public function test_it_can_set_client(): void
    {
        $client = Mockery::mock(Messaging::class);

        $message = FcmMessage::create()->usingClient($client);

        $this->assertSame($client, $message->client);
    }

    public function test_appends_android_options_into_custom(): void
    {
        $message = FcmMessage::create()
            ->notification(new Notification(title: 'title', body: 'body'))
            ->android(['notification' => ['channel_id' => 'channel_id']]);

        $payload = $message->toArray();

        $this->assertArrayHasKey('android', $payload);
        $this->assertArrayHasKey('notification', $payload['android']);
        $this->assertEquals('channel_id', $payload['android']['notification']['channel_id']);
    }

    public function test_appends_ios_options_into_custom(): void
    {
        $message = FcmMessage::create()
            ->ios(['payload' => ['aps' => ['sound' => 'sound']]]);

        $payload = $message->toArray();

        $this->assertArrayHasKey('apns', $payload);
        $this->assertArrayHasKey('payload', $payload['apns']);
        $this->assertEquals('sound', $payload['apns']['payload']['aps']['sound']);
    }

    public function test_preserves_existing_custom_keys_when_using_helpers(): void
    {
        $message = FcmMessage::create()
            ->custom(['meta' => ['a' => 1]])
            ->android(['notification' => ['color' => '#000']]);

        $payload = $message->toArray();

        $this->assertArrayHasKey('meta', $payload);
        $this->assertEquals(1, $payload['meta']['a']);
        $this->assertEquals('#000', $payload['android']['notification']['color']);
    }

    public function test_data_can_be_null(): void
    {
        $message = FcmMessage::create()->name('name')->data(null);

        $this->assertEquals(['name' => 'name'], $message->toArray());
    }

    public function test_custom_can_be_null(): void
    {
        $message = FcmMessage::create()->name('name')->custom(null);

        $this->assertEquals(['name' => 'name'], $message->toArray());
    }

    public function test_platform_options_can_be_set_when_custom_is_null(): void
    {
        $message = FcmMessage::create()
            ->custom(null)
            ->android(['priority' => 'high'])
            ->custom(null)
            ->ios(['headers' => ['apns-priority' => '10']]);

        $this->assertEquals([
            'apns' => ['headers' => ['apns-priority' => '10']],
        ], $message->toArray());
    }
}
