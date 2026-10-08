(() => {
 const token=document.querySelector('meta[name="csrf-token"]')?.content;
 document.querySelectorAll('[data-confirm]').forEach(b=>b.addEventListener('click',e=>{if(!confirm(b.dataset.confirm))e.preventDefault();}));
 document.querySelectorAll('[data-print]').forEach(b=>b.addEventListener('click',()=>window.print()));
 const references=JSON.parse(document.querySelector('.org-references')?.textContent||'{}');
 function updateRow(row){const type=row.querySelector('select')?.value;const old=row.querySelector('[data-reference]');if(!old)return;const name=old.name,value=old.value;let field;
 if(type==='student'){field=document.createElement('input');field.placeholder='UiAttend student ID';}
 else if(type==='all'||!type){field=document.createElement('input');field.readOnly=true;}
 else{field=document.createElement('select');const blank=new Option('Choose…','');field.append(blank);Object.entries(references[type]||{}).forEach(([id,label])=>field.append(new Option(label,id)));}
 field.dataset.reference='';field.name=name;field.value=value;old.replaceWith(field);
 }
 function wireRow(row){const select=row.querySelector('select');select?.addEventListener('change',()=>{row.querySelector('[data-reference]').value='';updateRow(row);});updateRow(row);}
 document.querySelectorAll('.org-target-row').forEach(wireRow);
 document.querySelectorAll('[data-add-target]').forEach(b=>b.addEventListener('click',()=>{const host=b.parentElement,rows=host.querySelectorAll('.org-target-row'),row=rows[rows.length-1].cloneNode(true),n=rows.length;row.querySelectorAll('[name]').forEach(f=>{f.name=f.name.replace(/\[\d+\]/,'['+n+']');f.value=f.type==='number'?'1':'';});b.before(row);wireRow(row);}));
 document.querySelector('[data-preview-audience]')?.addEventListener('click',async e=>{const form=e.target.closest('form'),data=new FormData(form);data.set('action','preview_audience');const output=document.getElementById('org-eligible-count');output.textContent='Calculating…';try{const result=await fetch('../server/organization_api.php',{method:'POST',headers:{'X-CSRF-Token':token},body:data}).then(r=>r.json());output.textContent=result.ok?result.count+' eligible students':result.message;}catch{output.textContent='Could not calculate eligibility.';}});
 document.querySelector('[data-use-defaults]')?.addEventListener('click',async e=>{
 const form=e.target.closest('form'),data=new FormData(form);data.set('action','default_audience');const output=document.getElementById('org-eligible-count');
 try{const res=await fetch('../server/organization_api.php',{method:'POST',headers:{'X-CSRF-Token':token},body:data}).then(r=>r.json());if(!res.ok){output.textContent=res.message;return;}
 const host=form.querySelector('[data-target-editor]'),add=host.querySelector('[data-add-target]');while(host.querySelectorAll('.org-target-row').length<res.targets.length)add.click();
 host.querySelectorAll('.org-target-row').forEach((row,i)=>{const t=res.targets[i];row.querySelector('input[type="number"]').value=t?.group_number||1;row.querySelector('select').value=t?.audience_type||'';row.querySelector('[data-reference]').value='';updateRow(row);row.querySelector('[data-reference]').value=t?.reference_value||'';});output.textContent='Organization defaults loaded. Confirm the audience before submission.';
 }catch{output.textContent='Could not load defaults.';}
 });
 const existing=document.querySelector('select[name="existing_user_id"]');if(existing){const toggle=()=>{existing.closest('form').querySelectorAll('input[name]').forEach(f=>{if(['first_name','last_name','email','username','institutional_id','contact_number'].includes(f.name))f.required=!existing.value;});};existing.addEventListener('change',toggle);toggle();}
})();
