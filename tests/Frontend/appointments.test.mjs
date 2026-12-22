import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { filterAppointments, navigateDate, periodDates, slotState, eventLanes } from '../../resources/js/appointments.js';
const records = [
 {id:'one',name:'Léa Martin',date:'2026-11-18',time:'10:30',duration:45,status:'to_confirm',mode:'inperson',type:'followup'},
 {id:'two',name:'Nora Petit',date:'2026-11-19',time:'11:00',duration:60,status:'confirmed',mode:'remote',type:'initial'},
 {id:'three',name:'Léa Martin',date:'2026-11-19',time:'11:15',duration:45,status:'cancelled',mode:'remote',type:'followup'},
];
test('appointment filters combine accent-insensitive patient, exact date, status, type and mode',()=>{
 assert.equal(filterAppointments(records,{query:'martin lea',date:'2026-11-18',status:'to_confirm',type:'followup',mode:'inperson'}).total,1);
 assert.equal(filterAppointments(records,{query:'nobody'}).total,0);
 assert.equal(filterAppointments(records,{query:'lea',status:'confirmed'}).total,0);
});
test('chronological sorting and pagination do not mutate appointment fixtures',()=>{
 const before=JSON.stringify(records);
 assert.equal(filterAppointments(records,{sort:'desc',pageSize:1}).items[0].id,'three');
 assert.equal(filterAppointments(records,{page:99,pageSize:2}).page,2);
 assert.equal(filterAppointments(records,{page:-1,pageSize:2}).page,1);
 assert.equal(filterAppointments(records,{query:'none'}).pages,1);
 assert.equal(JSON.stringify(records),before);
});
test('calendar periods start on Monday and date navigation handles leap years and month boundaries',()=>{
 assert.deepEqual(periodDates('2026-11-18','week'),['2026-11-16','2026-11-17','2026-11-18','2026-11-19','2026-11-20','2026-11-21','2026-11-22']);
 assert.equal(periodDates('2026-11-18','month').length,42);
 assert.equal(periodDates('2026-11-18','month')[0],'2026-10-26');
 assert.deepEqual(periodDates('2026-11-18','day'),['2026-11-18']);
 assert.equal(navigateDate('2026-12-31','month',1),'2027-01-01');
 assert.equal(navigateDate('2024-03-01','day',-1),'2024-02-29');
 assert.equal(navigateDate('2026-11-18','week',-1),'2026-11-11');
});
test('local conflict warning ignores cancelled records, excludes the edited fixture and handles adjacent slots',()=>{
 assert.deepEqual(slotState(records,{date:'2026-11-18',time:'10:45',duration:30}),{overlap:true,working:true});
 assert.equal(slotState(records,{date:'2026-11-18',time:'10:45',duration:30,exclude:'one'}).overlap,false);
 assert.equal(slotState(records,{date:'2026-11-18',time:'11:15',duration:30}).overlap,false);
 assert.equal(slotState(records,{date:'2026-11-19',time:'12:00',duration:30}).overlap,false);
 assert.equal(slotState(records,{date:'2026-11-21',time:'10:00',duration:30}).working,false);
 assert.equal(slotState(records,{date:'2026-11-18',time:'12:15',duration:30}).working,false);
});
test('overlapping events receive separate lanes without shrinking unrelated events',()=>{
 const lanes=eventLanes([{time:'11:00',duration:60,id:'a'},{time:'11:15',duration:45,id:'b'},{time:'14:00',duration:30,id:'c'}]);
 assert.equal(lanes[0].lanes,2);assert.equal(lanes[1].lanes,2);assert.notEqual(lanes[0].lane,lanes[1].lane);assert.equal(lanes[2].lanes,1);
});
test('preview interactions stay local and retain all four views and narrow-screen agenda',()=>{
 const js=readFileSync(new URL('../../resources/js/appointments.js',import.meta.url),'utf8');
 assert.doesNotMatch(js,/fetch\s*\(|XMLHttpRequest|\$\.ajax|localStorage|sessionStorage/);
 assert.match(js,/event\.preventDefault\(\)/);assert.match(js,/event\.persisted/);
 assert.match(js,/max-width: 575px/);assert.match(js,/narrow\.addEventListener\('change',render\)/);
 for(const view of ['month','week','day','list'])assert.match(js,new RegExp("'"+view+"'"));
 const css=readFileSync(new URL('../../resources/css/appointments.css',import.meta.url),'utf8');
 assert.match(css,/appointment-table-scroll \{ display:none/);assert.match(css,/appointment-list-cards \{ display:block/);assert.match(css,/prefers-reduced-motion/);
});
