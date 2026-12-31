import test from 'node:test';
import assert from 'node:assert/strict';
import {createPlayerFollow} from '../src/player-follow.js';
import {createHttpClient} from '../src/http.js';

test('click context cannot replace the initialized member target', async () => {
    const calls=[];
    const root={dataset:{playerFollowId:'42',playerFollowEndpoint:'/follow',playerFollowState:'idle'}};
    const control=createPlayerFollow({document:null,client:{post:async (...args)=>{
        calls.push(args);
        return {ok:true,status:calls.length===1?'followed':'unfollow'};
    }}});
    control.$el=root;
    control.init();
    control.$el={dataset:{}};
    await control.change();
    await control.change();
    assert.deepEqual(calls,[['/follow',{type:'User',id:'42',desired_user_follow:true}],['/follow',{type:'User',id:'42',desired_user_follow:false}]]);
    assert.equal(control.state,'idle');
    assert.equal(root.dataset.publicMutation,undefined);
});

test('missing HTTP target is rejected before fetch', async () => {
    const client=createHttpClient({origin:'https://example.test',fetch:()=>assert.fail('unexpected fetch')});
    for(const url of [undefined,null,'','undefined','null']) {
        await assert.rejects(client.post(url,{}),{code:'invalid_url'});
    }
});

test('private account request and cancellation preserve intent', async () => {
    const calls=[];
    const control=createPlayerFollow({document:null,client:{post:async (url,body)=>{
        calls.push(body.desired_user_follow);
        return {ok:true,status:calls.length===1?'requested':'unrequested'};
    }}});
    control.$el={dataset:{playerFollowId:'42',playerFollowEndpoint:'/follow'}};
    control.init();
    await control.change();
    assert.equal(control.state,'requested');
    await control.change();
    assert.equal(control.state,'idle');
    assert.deepEqual(calls,[true,false]);
});
