import {decoratePatientSections} from './health-literacy.js';
// Allowlist presentation data: no evidence, diagnostics, review state or internal notes.

export function patientPlanData(plan,{patientName='',patientVisibleNotes=false,preferredLanguage=null}={}) {

    const fields=['plan_title','plan_summary','primary_goals','dietary_preferences','allergies_and_intolerances','foods_to_prioritize','foods_or_patterns_to_limit','hydration_guidance','meal_structure','daily_notes','monitoring_items','follow_up','education_text'];

    const data={patient_name:patientName,preferred_language:preferredLanguage??plan.preferred_language??'fr',...Object.fromEntries(fields.map(field=>[field,plan[field]??null]))};

    data.shared_note=patientVisibleNotes===true?(plan.practitioner_notes??null):null;

    data.meal_days=plan.meal_days.map(day=>({day:day.day,meals:day.meals.map(meal=>({

        meal_type:meal.meal_type,title:meal.title,description:meal.description,

        ingredients:meal.ingredients.map(({name,amount,unit})=>({name,amount,unit})),

        portion_guidance:meal.portion_guidance,preparation_steps:[...meal.preparation_steps],notes:meal.notes,

    }))}));

    return data;

}



export function renderPatientPlan(root,data,labels,planLabels,literacy=null) {

    const doc=root.ownerDocument;

    const element=(tag,text,className)=>{const node=doc.createElement(tag);if(text!=null)node.textContent=String(text);if(className)node.className=className;return node;};

    const text=(parent,tag,value,className,key=null)=>{if(typeof value==='string'&&value.trim()){const node=element(tag,value,className);if(key&&node.dataset)node.dataset.hlSection=key;parent.append(node);}};

    const section=(parent,heading,value,key)=>{if(typeof value!=='string'||!value.trim())return;const block=element('section',null,'patient-plan-section');block.append(element('h3',heading));text(block,'p',value,null,key);parent.append(block);};

    root.querySelector('[data-patient-plan-heading]').textContent=data.plan_title||labels.title;

    root.querySelector('[data-patient-plan-name]').textContent=data.patient_name;

    const body=root.querySelector('[data-patient-plan-content]');body.replaceChildren();

    text(body,'p',data.plan_summary,'patient-plan-introduction','plan_summary');

    section(body,labels.goals,data.primary_goals,'primary_goals');

    section(body,labels.dietary_information,data.allergies_and_intolerances,'allergies_and_intolerances');

    section(body,labels.preferences,data.dietary_preferences,'dietary_preferences');

    section(body,labels.prioritize,data.foods_to_prioritize,'foods_to_prioritize');

    section(body,labels.limit,data.foods_or_patterns_to_limit,'foods_or_patterns_to_limit');

    section(body,labels.routine,data.meal_structure,'meal_structure');

    const meals=element('section',null,'patient-plan-days');meals.append(element('h3',labels.meals));

    data.meal_days.forEach((day,d)=>{

        if(!day.meals.length)return;

        const block=element('section',null,'patient-plan-day');block.append(element('h4',planLabels.day.replace(':number',day.day)));

        const cards=element('div',null,'patient-plan-meals');

        day.meals.forEach((meal,m)=>{

            const card=element('article',null,'patient-plan-meal');text(card,'p',planLabels.meal_types[meal.meal_type],'patient-plan-meal-type');

            card.append(element('h5',meal.title||planLabels.meal_types[meal.meal_type]));text(card,'p',meal.description,null,`meal.${d}.${m}.description`);

            if(meal.ingredients.length){card.append(element('h6',labels.ingredients));const list=element('ul');meal.ingredients.forEach(ingredient=>{

                const quantity=typeof ingredient.amount==='number'&&Number.isFinite(ingredient.amount)?[ingredient.amount,planLabels.units[ingredient.unit]??''].filter(value=>value!=='').join(' '):'';

                list.append(element('li',[ingredient.name,quantity].filter(Boolean).join(' — ')));

            });card.append(list);}

            if(meal.portion_guidance){card.append(element('h6',labels.portions));text(card,'p',meal.portion_guidance,null,`meal.${d}.${m}.portion_guidance`);}

            if(meal.preparation_steps.length){card.append(element('h6',labels.preparation));const steps=element('ol');meal.preparation_steps.forEach((step,i)=>text(steps,'li',step,null,`meal.${d}.${m}.preparation_${i}`));card.append(steps);}

            if(meal.notes){card.append(element('h6',labels.notes));text(card,'p',meal.notes,null,`meal.${d}.${m}.notes`);}

            cards.append(card);

        });block.append(cards);meals.append(block);

    });body.append(meals);

    section(body,labels.notes,data.daily_notes,'daily_notes');

    section(body,labels.hydration,data.hydration_guidance,'hydration_guidance');

    section(body,labels.monitoring,data.monitoring_items,'monitoring_items');

    section(body,labels.next_steps,data.follow_up,'follow_up');

    section(body,labels.shared_note,data.shared_note,'shared_note');
    if(data.education_text)section(body,literacy?.labels.education??labels.notes,data.education_text,'education_text');
    if(literacy)decoratePatientSections(root,literacy.model,literacy.labels);

}

