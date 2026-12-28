import test from 'node:test';
import assert from 'node:assert/strict';
import { rosterState } from '../src/confirm-forms.js';
test('exact starter count, reserve maximum and disjoint roster',()=>{
    assert.equal(rosterState(['1','2'],['3'],2,1).valid,true);
    assert.equal(rosterState(['1'],[],2,1).valid,false);
    assert.equal(rosterState(['1','2'],['2'],2,1).valid,false);
    assert.equal(rosterState(['1','2'],['3','4'],2,1).valid,false);
});
