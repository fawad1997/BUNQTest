<?php

declare(strict_types=1);

namespace Tests\Controllers;

use Tests\TestCase;

final class MessageControllerTest extends TestCase
{
    public function testSendMessageReturnsMessageData(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        $response = $this->authRequest(
            'POST',
            "/groups/{$group['id']}/messages",
            $user['token'],
            ['content' => 'Hello, world!'],
        );

        $this->assertSame(201, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertSame('Hello, world!', $body['data']['content']);
        $this->assertSame((int) $user['id'], (int) $body['data']['user_id']);
        $this->assertSame((int) $group['id'], (int) $body['data']['group_id']);
    }

    public function testSendMessageAsNonMemberReturns403(): void
    {
        [$creator, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        $bob      = $this->createTestUser('bob');
        $response = $this->authRequest(
            'POST',
            "/groups/{$group['id']}/messages",
            $bob['token'],
            ['content' => 'Sneaky message'],
        );

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testSendEmptyMessageReturns400(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        $response = $this->authRequest(
            'POST',
            "/groups/{$group['id']}/messages",
            $user['token'],
            ['content' => ''],
        );

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testListMessagesReturnsAll(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        $this->authRequest('POST', "/groups/{$group['id']}/messages", $user['token'], ['content' => 'Msg 1']);
        $this->authRequest('POST', "/groups/{$group['id']}/messages", $user['token'], ['content' => 'Msg 2']);
        $this->authRequest('POST', "/groups/{$group['id']}/messages", $user['token'], ['content' => 'Msg 3']);

        $response = $this->authRequest('GET', "/groups/{$group['id']}/messages", $user['token']);

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertCount(3, $body['data']);
        $this->assertSame('Msg 1', $body['data'][0]['content']);
        $this->assertSame('Msg 3', $body['data'][2]['content']);
    }

    public function testListMessagesAsNonMemberReturns403(): void
    {
        [$creator, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        $bob      = $this->createTestUser('bob');
        $response = $this->authRequest('GET', "/groups/{$group['id']}/messages", $bob['token']);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testListMessagesWithSinceIdReturnsOnlyNewer(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        // Send 5 messages
        for ($i = 1; $i <= 5; $i++) {
            $this->authRequest(
                'POST',
                "/groups/{$group['id']}/messages",
                $user['token'],
                ['content' => "Message {$i}"],
            );
        }

        // Get all messages to find an ID to use as cursor
        $allResponse = $this->authRequest('GET', "/groups/{$group['id']}/messages", $user['token']);
        $allMessages = $this->jsonBody($allResponse)['data'];
        $sinceId     = $allMessages[2]['id']; // 3rd message

        // Poll for messages since that ID
        $response = $this->authRequest(
            'GET',
            "/groups/{$group['id']}/messages",
            $user['token'],
            null,
            ['since_id' => (string) $sinceId],
        );

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertCount(2, $body['data']); // Should return messages 4 and 5
        $this->assertSame('Message 4', $body['data'][0]['content']);
        $this->assertSame('Message 5', $body['data'][1]['content']);
    }

    public function testListMessagesWithLimitParameter(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        for ($i = 1; $i <= 10; $i++) {
            $this->authRequest(
                'POST',
                "/groups/{$group['id']}/messages",
                $user['token'],
                ['content' => "Message {$i}"],
            );
        }

        $response = $this->authRequest(
            'GET',
            "/groups/{$group['id']}/messages",
            $user['token'],
            null,
            ['limit' => '3'],
        );

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertCount(3, $body['data']);
    }

    public function testListMessagesInEmptyGroupReturnsEmptyArray(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        $response = $this->authRequest('GET', "/groups/{$group['id']}/messages", $user['token']);

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertSame([], $body['data']);
    }

    public function testMessagesIncludeUsername(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Devs');

        $this->authRequest(
            'POST',
            "/groups/{$group['id']}/messages",
            $user['token'],
            ['content' => 'Hello'],
        );

        $response = $this->authRequest('GET', "/groups/{$group['id']}/messages", $user['token']);
        $body     = $this->jsonBody($response);

        $this->assertSame('alice', $body['data'][0]['username']);
    }

    public function testPollingWorkflowEndToEnd(): void
    {
        [$alice, $group] = $this->createTestUserAndGroup('alice', 'Chat Room');

        // Bob joins
        $bob = $this->createTestUser('bob');
        $this->authRequest('POST', "/groups/{$group['id']}/join", $bob['token']);

        // Alice sends a message
        $this->authRequest('POST', "/groups/{$group['id']}/messages", $alice['token'], ['content' => 'Hey Bob!']);

        // Bob polls — gets all messages (first poll, no since_id)
        $response = $this->authRequest('GET', "/groups/{$group['id']}/messages", $bob['token']);
        $messages = $this->jsonBody($response)['data'];
        $this->assertCount(1, $messages);
        $lastId = $messages[0]['id'];

        // Both send more messages
        $this->authRequest('POST', "/groups/{$group['id']}/messages", $bob['token'], ['content' => 'Hi Alice!']);
        $this->authRequest('POST', "/groups/{$group['id']}/messages", $alice['token'], ['content' => 'How are you?']);

        // Bob polls with since_id — gets only new messages
        $response = $this->authRequest(
            'GET',
            "/groups/{$group['id']}/messages",
            $bob['token'],
            null,
            ['since_id' => (string) $lastId],
        );
        $newMessages = $this->jsonBody($response)['data'];
        $this->assertCount(2, $newMessages);
        $this->assertSame('Hi Alice!', $newMessages[0]['content']);
        $this->assertSame('How are you?', $newMessages[1]['content']);
    }
}
