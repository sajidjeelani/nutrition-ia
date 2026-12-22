import { checkPatientForm } from './patients.js';

const normalise = value => String(value ?? '').normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const dateObject = date => new Date(date + 'T12:00:00');
const iso = date => [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
export function shiftDate(date, days) { const next = dateObject(date); next.setDate(next.getDate() + days); return iso(next); }
export function navigateDate(date, view, step) {
    if (view !== 'month') return shiftDate(date, step * (view === 'week' ? 7 : 1));
    const next = dateObject(date); next.setDate(1); next.setMonth(next.getMonth() + step); return iso(next);
}
export function periodDates(date, view) {
    if (view === 'day') return [date];
    const first = dateObject(date);
    if (view === 'month') first.setDate(1);
    first.setDate(first.getDate() - (first.getDay() + 6) % 7);
    return Array.from({ length: view === 'month' ? 42 : 7 }, (_, i) => shiftDate(iso(first), i));
}
export function filterAppointments(records, { query = '', date = '', status = '', type = '', mode = '', sort = 'asc', page = 1, pageSize = 8 } = {}) {
    const terms = normalise(query.trim()).split(/\s+/).filter(Boolean);
    const filtered = records.filter(record => terms.every(term => normalise(record.name).includes(term))
        && (!date || record.date === date) && (!status || record.status === status)
        && (!type || record.type === type) && (!mode || record.mode === mode))
        .sort((a, b) => (a.date + a.time).localeCompare(b.date + b.time) * (sort === 'desc' ? -1 : 1));
    const size = Math.max(1, Math.floor(Number(pageSize)) || 8);
    const pages = Math.max(1, Math.ceil(filtered.length / size));
    const current = Math.max(1, Math.min(pages, Math.floor(Number(page)) || 1));
    return { items: filtered.slice((current - 1) * size, current * size), total: filtered.length, page: current, pages };
}
const minutes = time => Number(time.split(':')[0]) * 60 + Number(time.split(':')[1]);
const active = record => !['cancelled', 'no_show'].includes(record.status);
export function slotState(records, { date, time, duration, exclude = '' }) {
    const start = minutes(time), end = start + Number(duration), weekday = dateObject(date).getDay();
    const overlap = records.some(record => record.id !== exclude && record.date === date && active(record)
        && start < minutes(record.time) + Number(record.duration) && end > minutes(record.time));
    const working = weekday > 0 && weekday < 6 && ((start >= 540 && end <= 750) || (start >= 840 && end <= 1080));
    return { overlap, working };
}
/** Assign lanes per connected overlap group, including the minimum visible block height. */
export function eventLanes(records) {
    const result = records.map(record => ({ ...record, start: minutes(record.time), end: minutes(record.time) + Math.max(44, Number(record.duration)) }))
        .sort((a,b) => a.start - b.start);
    let group = [], groupEnd = -1;
    const flush = () => {
        const ends = [];
        group.forEach(record => { let lane = ends.findIndex(end => end <= record.start); if (lane < 0) lane = ends.length; ends[lane] = record.end; record.lane = lane; });
        group.forEach(record => { record.lanes = ends.length; });
        group = [];
    };
    result.forEach(record => { if (record.start >= groupEnd) { flush(); groupEnd = -1; } group.push(record); groupEnd = Math.max(groupEnd, record.end); });
    flush(); return result;
}

export function initAppointmentPreviews($, bootstrap) {
    const root = document.querySelector('[data-appointment-studio]');
    if (!root) return;
    const data = JSON.parse(document.getElementById('appointment-data').textContent);
    const { records, labels: t, locale } = data;
    const label = (text, values = {}) => Object.entries(values).reduce((s, [k,v]) => s.replaceAll(':' + k, v), text);
    const formatDate = (date, options = { day: 'numeric', month: 'short', year: 'numeric' }) => new Intl.DateTimeFormat(locale, options).format(dateObject(date));
    const el = (tag, className = '', text = '') => { const node = document.createElement(tag); node.className = className; node.textContent = text; return node; };
    const status = record => el('span', 'appointment-status appointment-status--' + record.status, t.statuses[record.status]);
    const link = (record, text = record.name, cls = '') => { const node = el('a', cls, text); node.href = record.url; return node; };
    const duration = record => label(t.minutes, { count: record.duration });
    function agendaItem(record) {
        const item = el('article', 'appointment-agenda-item');
        const time = el('div', 'appointment-agenda-time'); time.append(el('strong', '', record.time), el('small', '', duration(record)));
        const person = el('div', 'appointment-agenda-person'); const avatar = el('span', 'appointment-initials', record.name.split(' ').map(part => part[0]).slice(0,2).join('')); avatar.setAttribute('aria-hidden','true');
        const body = el('div'); body.append(link(record), el('p', '', formatDate(record.date) + ' · ' + t.types[record.type]), el('small', '', t.modes[record.mode] + ' · ' + t.reason_value));
        person.append(avatar, body); item.append(time, person, status(record), link(record, '→', 'appointment-open')); item.lastChild.setAttribute('aria-label', t.open + ' — ' + record.name); return item;
    }
    function empty(container) { const box = el('div', 'appointment-empty'); box.append(el('h3','',t.empty),el('p','',t.empty_copy)); container.append(box); }
    const calendar = root.querySelector('[data-appointment-calendar]');
    if (calendar) {
        let view = ['month','week','day','list'].includes(location.hash.slice(1)) ? location.hash.slice(1) : 'week';
        let date = data.initialDate, page = 1;
        const narrow = window.matchMedia('(max-width: 575px)');
        const grid = calendar.querySelector('[data-calendar-grid]'), agenda = calendar.querySelector('[data-calendar-agenda]'), agendaItems = calendar.querySelector('[data-agenda-items]'), list = calendar.querySelector('[data-calendar-list]');
        function renderList() {
            const filters = Object.fromEntries([...calendar.querySelectorAll('[data-appointment-filter]')].map(node => [node.dataset.appointmentFilter, node.value]));
            const result = filterAppointments(records, { ...filters, page }); page = result.page;
            const rows = calendar.querySelector('[data-list-rows]'), cards = calendar.querySelector('[data-list-cards]'); rows.replaceChildren(); cards.replaceChildren();
            result.items.forEach(record => {
                const row = el('tr');
                [link(record), formatDate(record.date), record.time, duration(record), t.types[record.type], t.modes[record.mode], status(record), link(record,t.open)].forEach(value => { const cell = el('td'); if (typeof value === 'string') cell.textContent = value; else cell.append(value); row.append(cell); });
                rows.append(row); cards.append(agendaItem(record));
            });
            if (!result.total) { const row = el('tr'), cell = el('td'); cell.colSpan = 8; empty(cell); row.append(cell); rows.append(row); empty(cards); }
            calendar.querySelector('[data-list-count]').textContent = label(t.results, {count:result.total});
            calendar.querySelector('[data-list-page-label]').textContent = label(t.page, {page, pages:result.pages});
            calendar.querySelector('[data-list-page="-1"]').disabled = page <= 1;
            calendar.querySelector('[data-list-page="1"]').disabled = page >= result.pages;
        }
        function render() {
            const dates = periodDates(date, view === 'list' ? 'day' : view);
            calendar.querySelector('[data-calendar-heading]').textContent = view === 'month' ? formatDate(date,{month:'long',year:'numeric'})
                : view === 'week' ? formatDate(dates[0]) + ' – ' + formatDate(dates[6]) : view === 'list' ? t.title : formatDate(date,{weekday:'long',day:'numeric',month:'long',year:'numeric'});
            calendar.querySelectorAll('[data-calendar-view]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.calendarView === view)));
            grid.hidden = view === 'list' || view === 'day' || narrow.matches;
            agenda.hidden = view === 'list' || (view !== 'day' && !narrow.matches);
            list.hidden = view !== 'list';
            calendar.querySelectorAll('[data-calendar-step], [data-calendar-today]').forEach(button => { button.disabled = view === 'list'; });
            grid.replaceChildren(); agendaItems.replaceChildren();
            if (view === 'list') { renderList(); return; }
            const inPeriod = records.filter(record => dates.includes(record.date));
            calendar.querySelector('[data-agenda-heading]').textContent = view === 'day' ? t.views.day : t.mobile_agenda;
            inPeriod.forEach(record => agendaItems.append(agendaItem(record)));
            if (!inPeriod.length) empty(agendaItems);
            if (grid.hidden) return;
            grid.className = 'appointment-calendar-grid appointment-calendar-grid--' + view;
            if (view === 'month') {
                const headers = el('div','appointment-month-weekdays'); dates.slice(0,7).forEach(day => headers.append(el('span','',formatDate(day,{weekday:'short'})))); grid.append(headers);
                const cells = el('div','appointment-month-cells');
                dates.forEach(day => {
                    const cell = el('div','appointment-month-day' + (day.slice(0,7) !== date.slice(0,7) ? ' is-outside' : '') + (day === data.today ? ' is-today' : ''));
                    const button = el('button','appointment-day-number', String(Number(day.slice(-2)))); button.type = 'button'; button.setAttribute('aria-label',formatDate(day)); if(day === data.today) button.setAttribute('aria-current','date'); button.addEventListener('click',()=>{date=day; view='day'; render();}); cell.append(button);
                    const events = records.filter(record=>record.date === day);
                    events.slice(0,2).forEach(record=> { const event = link(record,record.time + ' ' + record.name,'appointment-month-event'); event.title = [t.types[record.type],t.modes[record.mode],duration(record),t.statuses[record.status]].join(' · '); cell.append(event); });
                    if(events.length > 2) { const more = el('button','appointment-more',label(t.more,{count:events.length-2})); more.type='button'; more.addEventListener('click',()=>{date=day;view='day';render();});cell.append(more); } cells.append(cell);
                }); grid.append(cells);
            } else {
                const wrap = el('div','appointment-week-scroll'), week = el('div','appointment-week');
                const corner = el('div','appointment-week-corner',t.time); week.append(corner);
                dates.forEach(day=>{ const header=el('div','appointment-week-heading'+(day===data.today?' is-today':'')); header.append(el('span','',formatDate(day,{weekday:'short'})),el('strong','',formatDate(day,{day:'numeric',month:'short'})));if(day===data.today)header.setAttribute('aria-current','date');week.append(header); });
                const scale=el('div','appointment-time-scale');for(let hour=8;hour<19;hour++) { const tick=el('span','',String(hour).padStart(2,'0')+':00');tick.style.top=(hour-8)*88+'px';scale.append(tick); }week.append(scale);
                dates.forEach(day=>{
                    const column=el('div','appointment-week-column'+(day===data.today?' is-today':'')); const weekday=dateObject(day).getDay();
                    if(weekday>0&&weekday<6) [ [9,12.5],[14,18] ].forEach(([start,end])=>{const area=el('div','appointment-working-region');area.style.top=(start-8)*88+'px';area.style.height=(end-start)*88+'px';column.append(area);});
                    for(let hour=8;hour<19;hour++){const slot=el('a','appointment-empty-slot');slot.href=data.createUrl+'?date='+day+'&time='+String(hour).padStart(2,'0')+':00';slot.setAttribute('aria-label',formatDate(day)+' — '+label(t.create_slot,{time:String(hour).padStart(2,'0')+':00'}));slot.style.top=(hour-8)*88+'px';column.append(slot);}
                    eventLanes(inPeriod.filter(record=>record.date===day)).forEach(record=>{
                        const event=link(record,'','appointment-week-event appointment-week-event--'+record.status);event.style.top=(record.start-480)*88/60+'px';event.style.height=Math.max(62,record.duration*88/60)+'px';event.style.left=`calc(${record.lane*100/record.lanes}% + 3px)`;event.style.width=`calc(${100/record.lanes}% - 6px)`;
                        event.append(el('strong','',record.name),el('span','',record.time+' · '+duration(record)),el('small','',t.types[record.type]+' · '+t.modes[record.mode]),el('small','',t.statuses[record.status]));
                        event.title=[record.name,record.time,duration(record),t.types[record.type],t.modes[record.mode],t.statuses[record.status],...(record.lanes>1?[t.overlap]:[])].join(' · ');event.setAttribute('aria-label',event.title);column.append(event);
                    });week.append(column);
                });wrap.append(week);grid.append(wrap);
            }
        }
        $(calendar).on('click','[data-calendar-view]',function(){view=this.dataset.calendarView;history.replaceState(null,'','#'+view);render();})
            .on('click','[data-calendar-step]',function(){date=navigateDate(date,view,Number(this.dataset.calendarStep));render();})
            .on('click','[data-calendar-today]',()=>{date=data.today;render();})
            .on('input change','[data-appointment-filter]',()=>{page=1;renderList();})
            .on('click','[data-filter-reset]',()=>{calendar.querySelectorAll('[data-appointment-filter]').forEach(control=>control.value=control.dataset.appointmentFilter==='sort'?'asc':'');page=1;renderList();})
            .on('click','[data-list-page]',function(){page+=Number(this.dataset.listPage);renderList();});
        narrow.addEventListener('change',render); render();
    }
    const form = root.querySelector('[data-appointment-form]');
    const notice = message => { document.querySelector('[data-appointment-notice-copy]').textContent = message; bootstrap.Modal.getOrCreateInstance(document.getElementById('appointment-notice')).show(); };
    if (form) {
        // No field names and a disabled fieldset prevent any submission before JS initialises.
        $(form).on('submit',event=>{ event.preventDefault(); const invalid=checkPatientForm(form);if(invalid){invalid.focus();return;}notice(form.dataset.result); });
        const picker=form.querySelector('#appointment-patient'), search=form.querySelector('#appointment-patient-search');
        function patientContext(){form.querySelectorAll('[data-patient-context]').forEach(node=>node.hidden=node.dataset.patientContext!==picker.value);}
        $(picker).on('change',patientContext);
        $(search).on('input',()=>{const query=normalise(search.value);[...picker.options].forEach(option=>{option.hidden=!!option.value&&option.value!==picker.value&&!normalise(option.textContent).includes(query);});});
        function mode(){const remote=form.querySelector('#appointment-mode').value==='remote';form.querySelector('[data-location-field]').hidden=remote;form.querySelector('#appointment-location').disabled=remote;form.querySelector('[data-remote-info]').hidden=!remote;}
        function conflict(){const state=slotState(records,{date:form.querySelector('#appointment-date').value,time:form.querySelector('#appointment-time').value,duration:form.querySelector('#appointment-duration').value,exclude:form.dataset.fixture});const feedback=form.querySelector('[data-slot-feedback]');feedback.textContent=state.overlap?t.conflict:!state.working?t.outside_warning:t.clear_slot;feedback.classList.toggle('is-warning',state.overlap||!state.working);}
        $(form).on('input change','#appointment-date, #appointment-time, #appointment-duration',conflict).on('change','#appointment-mode',mode);
        form.querySelector('[data-appointment-fields]').disabled=false;patientContext();mode();conflict();
        window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});
    }
    $('[data-appointment-action]').on('click',()=>bootstrap.Modal.getOrCreateInstance(document.getElementById('appointment-confirm')).show());
    $('[data-appointment-confirm]').on('click',()=>{bootstrap.Modal.getInstance(document.getElementById('appointment-confirm')).hide();bootstrap.Toast.getOrCreateInstance(document.getElementById('appointment-toast')).show();});
}
