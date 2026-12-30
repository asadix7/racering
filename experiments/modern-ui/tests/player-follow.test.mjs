import test from 'node:test';
import assert from 'node:assert/strict';
import {createPlayerFollow} from '../src/player-follow.js';

const make=(post,state='idle')=>{
    const control=createPlayerFollow({client:{post},document:new EventTarget()});
    control.$el={dataset:{playerFollowId:'42',playerFollowEndpoint:'/api/toggleFollow',playerFollowState:state}};
    control.init();
    return control;
};

test('private request and cancellation respect server status',async()=>{
    const responses=['requested','unrequested'];
    const control=make(async(url,body)=>{
        assert.equal(url,'/api/toggleFollow');
        assert.deepEqual(body,{type:'User',id:'42',desired_user_follow:responses.length===2});
        return {ok:true,status:responses.shift()};
    });
    await control.change(); assert.equal(control.state,'requested');
    await control.change(); assert.equal(control.state,'idle');
});
test('pending mutation is deduplicated and uncertain toggle cannot repeat',async()=>{
    let reject,calls=0;
    const control=make(()=>{calls++;return new Promise((_,fail)=>{reject=fail;});});
    const pending=control.change();
    assert.equal(control.$el.dataset.publicMutation,'true');
    await control.change();assert.equal(calls,1);
    reject(new Error('network'));await pending;
    assert.equal(control.uncertain,true);
    assert.equal(control.$el.dataset.publicMutation,undefined);
    await control.change();assert.equal(calls,1);
});
test('explicit rejection preserves state and displays feedback',async()=>{
    const control=make(async()=>({ok:false,msg:'محدود شده'}),'following');
    await control.change();
    assert.equal(control.state,'following');
    assert.equal(control.error,'محدود شده');
    assert.equal(control.uncertain,false);
});
