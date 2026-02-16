<?php

declare(strict_types=1);

namespace Tests\Controllers;

use Tests\TestCase;

final class GroupControllerTest extends TestCase
{
    public function testCreateGroupReturnsGroupData(): void
    {
        $user = $this->createTestUser('alice');

        $response = $this->authRequest('POST', '/groups', $user['token'], ['name' => 'Developers']);

        $this->assertSame(201, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertSame('Developers', $body['data']['name']);
        $this->assertArrayHasKey('id', $body['data']);
    }

    public function testCreateGroupWithEmptyNameReturns400(): void
    {
        $user = $this->createTestUser('alice');

        $response = $this->authRequest('POST', '/groups', $user['token'], ['name' => '']);

        $this->assertSame(400, $response->getStatusCode());
    }

    public function testCreateGroupWithoutAuthReturns401(): void
    {
        $response = $this->request('POST', '/groups', ['name' => 'Developers']);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testListGroupsReturnsAllGroups(): void
    {
        $user = $this->createTestUser('alice');

        $this->authRequest('POST', '/groups', $user['token'], ['name' => 'Group A']);
        $this->authRequest('POST', '/groups', $user['token'], ['name' => 'Group B']);

        $response = $this->authRequest('GET', '/groups', $user['token']);

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertCount(2, $body['data']);
        $this->assertSame('Group A', $body['data'][0]['name']);
        $this->assertSame('Group B', $body['data'][1]['name']);
    }

    public function testShowGroupReturnsGroupDetails(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Developers');

        $response = $this->authRequest('GET', "/groups/{$group['id']}", $user['token']);

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertSame('Developers', $body['data']['name']);
    }

    public function testShowNonExistentGroupReturns404(): void
    {
        $user = $this->createTestUser('alice');

        $response = $this->authRequest('GET', '/groups/9999', $user['token']);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testJoinGroupSuccessfully(): void
    {
        [$creator, $group] = $this->createTestUserAndGroup('alice', 'Developers');

        $bob      = $this->createTestUser('bob');
        $response = $this->authRequest('POST', "/groups/{$group['id']}/join", $bob['token']);

        $this->assertSame(200, $response->getStatusCode());

        $body = $this->jsonBody($response);
        $this->assertStringContainsString('Joined', $body['message']);
    }

    public function testJoinGroupAlreadyMemberReturns409(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Developers');

        // Creator is auto-joined, so joining again should conflict
        $response = $this->authRequest('POST', "/groups/{$group['id']}/join", $user['token']);

        $this->assertSame(409, $response->getStatusCode());
    }

    public function testJoinNonExistentGroupReturns404(): void
    {
        $user = $this->createTestUser('alice');

        $response = $this->authRequest('POST', '/groups/9999/join', $user['token']);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testLeaveGroupSuccessfully(): void
    {
        [$creator, $group] = $this->createTestUserAndGroup('alice', 'Developers');

        $bob = $this->createTestUser('bob');
        $this->authRequest('POST', "/groups/{$group['id']}/join", $bob['token']);

        $response = $this->authRequest('DELETE', "/groups/{$group['id']}/leave", $bob['token']);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testLeaveGroupNotMemberReturns404(): void
    {
        [$creator, $group] = $this->createTestUserAndGroup('alice', 'Developers');

        $bob      = $this->createTestUser('bob');
        $response = $this->authRequest('DELETE', "/groups/{$group['id']}/leave", $bob['token']);

        $this->assertSame(404, $response->getStatusCode());
    }

    public function testCreatorAutoJoinedToGroup(): void
    {
        [$user, $group] = $this->createTestUserAndGroup('alice', 'Developers');

        // Creator should already be a member — sending a message should work
        $response = $this->authRequest(
            'POST',
            "/groups/{$group['id']}/messages",
            $user['token'],
            ['content' => 'Hello!'],
        );

        $this->assertSame(201, $response->getStatusCode());
    }
}
