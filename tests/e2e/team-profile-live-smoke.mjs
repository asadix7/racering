import assert from 'node:assert/strict';
import { mountProfileLive } from '../../experiments/modern-ui/src/team-profile-live.js';
import { createTeamProfile } from '../../experiments/modern-ui/src/team-profile.js';

const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
const teamId = '01J00000000000000000000000';

function emitter() {
    const listeners = new Map();
    return {
        bind(name, fn) { listeners.set(name, fn); },
        unbind(name, fn) { if (listeners.get(name) === fn) listeners.delete(name); },
        emit(name, value) { listeners.get(name)?.(value); },
        listeners,
    };
}
function fakeClient() {
    const channels = new Map();
    return {
        channels,
        connection: emitter(),
        subscribe(name) {
            const channel = emitter();
            channels.set(name, channel);
            return channel;
        },
        unsubscribe(name) { channels.delete(name); },
        disconnect() { this.disconnected = true; },
    };
}

export async function runTeamProfileLiveChecks() {
    const client = fakeClient();
    const calls = [];
    let busy = false;
    const states = [];
    const live = mountProfileLive({
        client, teamId, userId: '42', delay: 1,
        refresh: async scope => { calls.push(scope); },
        busy: () => busy,
        status: (_message, state) => states.push(state),
    });
    const pub = client.channels.get('teams.public.' + teamId);
    const priv = client.channels.get('private-App.Models.User.42');
    assert.ok(pub && priv);
    assert.equal(states.at(-1), 'connecting');
    priv.emit('pusher:subscription_error');
    assert.equal(states.at(-1), 'error');
    pub.emit('teams.public.updated', { refresh: false });
    await wait(10);
    assert.deepEqual(calls, []);
    priv.emit('teams.updated', { refresh: true });
    await wait(10);
    assert.deepEqual(calls, ['header']);
    busy = true;
    pub.emit('teams.public.updated', { refresh: true });
    priv.emit('teams.updated', { refresh: true });
    pub.emit('teams.public.updated', { refresh: true });
    await wait(10);
    assert.deepEqual(calls, ['header']);
    busy = false;
    await wait(20);
    assert.deepEqual(calls, ['header', 'snapshot']);
    pub.emit('pusher:subscription_succeeded');
    assert.equal(states.at(-1), 'error');
    await wait(10);
    assert.deepEqual(calls, ['header', 'snapshot', 'snapshot']);
    priv.emit('pusher:subscription_succeeded');
    assert.equal(states.at(-1), 'connected');
    client.connection.emit('state_change', { current: 'unavailable' });
    assert.equal(states.at(-1), 'error');
    client.connection.emit('state_change', { current: 'connecting' });
    assert.equal(states.at(-1), 'connecting');
    client.connection.emit('state_change', { current: 'disconnected' });
    assert.equal(states.at(-1), 'disconnected');
    live.schedule();
    live.destroy();
    pub.emit('teams.public.updated', { refresh: true });
    await wait(10);
    assert.equal(calls.length, 3);
    assert.equal(client.channels.size, 0);
    assert.equal(pub.listeners.size, 0);
    assert.equal(priv.listeners.size, 0);
    assert.equal(client.connection.listeners.size, 0);
    assert.equal(client.disconnected, true);

    const guest = fakeClient();
    const guestLive = mountProfileLive({
        client: guest, teamId, refresh: async () => {}, busy: () => false, status: () => {},
    });
    assert.deepEqual([...guest.channels.keys()], ['teams.public.' + teamId]);
    guestLive.destroy();

    const manual = [];
    const fallback = mountProfileLive({
        teamId, delay: 1, refresh: async scope => { manual.push(scope); }, busy: () => false, status: () => {},
    });
    fallback.schedule();
    await wait(10);
    assert.deepEqual(manual, ['snapshot']);
    fallback.destroy();

    // Two independent navigations must merge their query parameters when responses finish.
    const window = {
        location: { href: 'https://app.test/teams/test-profile', origin: 'https://app.test' },
        history: { state: null, pushState(_state, _title, url) { window.location.href = String(url); } },
        addEventListener() {}, removeEventListener() {},
    };
    const responses = new Map();
    const profile = createTeamProfile({ window, client: {
        get(url) {
            return new Promise(resolve => responses.set(new URL(url).searchParams.get('section'), resolve));
        },
    } });
    profile.$root = { dataset: { profileUrl: '/teams/test-profile' } };
    const panel = { replaceChildren() {} };
    profile.$refs = { posts: panel, members: panel };
    profile.init();
    const posts = profile.fetchPanel('posts', window.location.href + '?posts_page=2', { push: true });
    const members = profile.fetchPanel('members', window.location.href + '?members_page=3', { push: true });
    await wait(0);
    responses.get('members')({});
    await members;
    responses.get('posts')({});
    await posts;
    assert.equal(new URL(window.location.href).searchParams.get('posts_page'), '2');
    assert.equal(new URL(window.location.href).searchParams.get('members_page'), '3');
    profile.destroy();

    // A transfer receipt remains useful only while the destination is open.
    const receiptProfile = createTeamProfile({ window, client: { get: async () => ({}) } });
    receiptProfile.$root = { dataset: { profileUrl: '/teams/test-profile' } };
    let membershipMode = 'open';
    receiptProfile.$refs = { header: {
        replaceChildren() {},
        querySelector(selector) {
            if (selector === 'dialog[open]') return null;
            if (selector === 'form') return {};
            if (selector === '[data-profile-name]') return { dataset: { profileMembershipMode: membershipMode } };
            return null;
        },
    } };
    receiptProfile.init();
    receiptProfile.joined = true;
    receiptProfile.membershipLink = 'https://app.test/dashboard/teams/transfer?target=team';
    await receiptProfile.fetchLive('header');
    assert.equal(receiptProfile.joined, true);
    membershipMode = 'approval';
    await receiptProfile.fetchLive('header');
    assert.equal(receiptProfile.joined, false);
    receiptProfile.destroy();
}
