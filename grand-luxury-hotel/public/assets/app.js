document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault()}));
document.querySelectorAll('input[type="date"][name="check_in"]').forEach(input=>input.addEventListener('change',()=>{const out=document.querySelector('input[name="check_out"]');if(out){out.min=input.value;if(out.value && out.value<=input.value)out.value='';}}));
document.querySelectorAll('.password-toggle').forEach(button=>{
  button.addEventListener('click',()=>{
    const input=button.closest('.password-wrap').querySelector('input');
    const show=input.type==='password';
    input.type=show?'text':'password';
    button.textContent=show?'Hide':'Show';
    button.setAttribute('aria-label',show?'Hide password':'Show password');
    button.setAttribute('aria-pressed',show?'true':'false');
  });
});
