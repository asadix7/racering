@extends('frontend.layouts.master')
@section('content')
<style>
.pw-wrap{max-width:620px;margin:155px auto 50px;padding:28px;background:#171820;border-radius:18px;color:#fff;position:relative;z-index:1}.pw-step{display:none}.pw-step.active{display:block}.pw-progress{display:flex;gap:6px;margin:20px 0}.pw-progress span{height:5px;flex:1;background:#444;border-radius:5px}.pw-progress span.active{background:#f10039}.pw-actions{display:flex;justify-content:space-between;margin-top:24px}.pw-actions button{border:0;border-radius:8px;padding:10px 22px;background:#f10039;color:#fff;cursor:pointer}.pw-actions .back,.pw-skip{background:transparent;color:#bbb}.pw-input{display:block;width:100%;box-sizing:border-box;padding:12px;margin:8px 0 14px;border-radius:8px;border:1px solid #555;background:#22242d;color:#fff}.pw-msg{min-height:22px;font-size:13px}.pw-avatar{max-width:260px;max-height:260px;display:block;margin:15px auto;border-radius:50%;object-fit:cover}.pw-summary{line-height:2;background:#22242d;padding:15px;border-radius:10px}
.pw-help{font-size:13px;line-height:1.9;color:#aeb4c2;margin:-5px 0 18px}
@media (max-width: 767px){.pw-wrap{margin:100px 14px 30px;padding:20px}.pw-actions button{padding:9px 15px}}
body.light-mode .pw-wrap{background:#fff;color:#20232c;box-shadow:0 12px 35px rgba(20,25,40,.12)}
body.light-mode .pw-input{background:#f7f8fb;color:#20232c;border-color:#d8dce5}
body.light-mode .pw-input::placeholder{color:#818797}
body.light-mode .pw-progress span{background:#d9dce4}
body.light-mode .pw-progress span.active{background:#f10039}
body.light-mode .pw-actions .back,body.light-mode .pw-skip{color:#626978}
body.light-mode .pw-summary{background:#f4f5f8;color:#303541}
body.light-mode .pw-help{color:#687080}
</style>
<div class="pw-wrap" dir="rtl">
    <h2>تکمیل اطلاعات حساب</h2><p>اطلاعات حساب خود را مرحله‌به‌مرحله تکمیل کنید.</p>
    <div class="pw-progress"><span class="active"></span><span></span><span></span><span></span></div>
    <form id="profileWizard" enctype="multipart/form-data">
        @csrf
        <section class="pw-step active" data-step="0"><h3>نام کاربری و رمز عبور</h3>
            <input class="pw-input" id="username" name="username" placeholder="نام کاربری" value="{{ $data['username'] ?? '' }}" required><div id="usernameMsg" class="pw-msg"></div>
            <input class="pw-input" type="password" name="password" placeholder="رمز عبور (حداقل ۸ کاراکتر)" required>
            <input class="pw-input" type="password" name="password_confirmation" placeholder="تکرار رمز عبور" required>
        </section>
        <section class="pw-step" data-step="1"><h3>نام و نام خانوادگی</h3>
            <input class="pw-input" name="first_name" placeholder="نام" value="{{ $data['first_name'] ?? '' }}" required>
            <input class="pw-input" name="last_name" placeholder="نام خانوادگی" value="{{ $data['last_name'] ?? '' }}" required>
        </section>
        <section class="pw-step" data-step="2"><h3>تصویر پروفایل</h3><p>این مرحله اختیاری است.</p>
            <input class="pw-input" id="avatar" type="file" accept="image/*"><canvas id="avatarCanvas" width="400" height="400" style="display:none"></canvas><img id="avatarPreview" class="pw-avatar" style="display:none" alt="پیش‌نمایش تصویر">
        </section>
        <section class="pw-step" data-step="3"><h3>نام نمایشی و تأیید نهایی</h3>
            <input class="pw-input" name="displayName" placeholder="نام نمایشی" value="{{ $data['displayName'] ?? '' }}" required>
            <p class="pw-help">این نام در سراسر سایت و مسابقات نمایش داده می‌شود و نام و نام خانوادگی اصلی شما خصوصی باقی می‌ماند.</p>
            <div class="pw-summary" id="summary"></div><p>پس از تأیید، اطلاعات حساب ذخیره می‌شود.</p>
        </section>
        <div class="pw-actions"><button type="button" class="back" id="back" style="display:none">مرحله قبل</button><button type="button" id="next">مرحله بعد</button></div>
    </form>
    <form method="POST" action="{{ route('profile.wizard.skip') }}" style="text-align:center;margin-top:12px">@csrf<button class="pw-skip" type="submit">فعلاً رد می‌کنم</button></form>
</div>
<script>
(function(){const form=document.getElementById('profileWizard'),steps=[...document.querySelectorAll('.pw-step')],bars=[...document.querySelectorAll('.pw-progress span')],next=document.getElementById('next'),back=document.getElementById('back');let current=0,cropped=null;
function show(){steps.forEach((s,i)=>s.classList.toggle('active',i===current));bars.forEach((b,i)=>b.classList.toggle('active',i<=current));back.style.display=current?'inline-block':'none';next.textContent=current===3?'تأیید و تکمیل':'مرحله بعد';if(current===3){let d=new FormData(form);document.getElementById('summary').innerHTML='<b>نام نمایشی:</b> '+escapeHtml(d.get('displayName'))+'<br><b>نام کاربری:</b> '+escapeHtml(d.get('username'))+'<br><b>نام:</b> '+escapeHtml(d.get('first_name'))+' '+escapeHtml(d.get('last_name'))+'<br><b>تصویر:</b> '+(cropped?'انتخاب شده':'انتخاب نشده');}}
function escapeHtml(v){return String(v||'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));}
async function post(url,data){let r=await fetch(url,{method:'POST',headers:{'X-CSRF-TOKEN':form.querySelector('[name=_token]').value,'Accept':'application/json'},body:data});let j=await r.json();if(!r.ok){let validation=Object.values(j.errors||{}).flat()[0];throw new Error(validation||j.message||'اطلاعات واردشده صحیح نیست')}return j;}
function toast(type,message){if(typeof showDashToast==='function')showDashToast(type,message);else if(typeof showToast==='function')showToast(message,type);}
next.onclick=async()=>{try{let d=new FormData(form);if(current===0)await post('{{ route('profile.wizard.username') }}',d);if(current===1)await post('{{ route('profile.wizard.name') }}',d);if(current===2&&cropped){let x=new FormData();x.append('avatar',cropped,'avatar.jpg');await post('{{ route('profile.wizard.avatar') }}',x);}if(current===3){let j=await post('{{ route('profile.wizard.complete') }}',new FormData(form));toast('success','اطلاعات حساب با موفقیت ذخیره شد');location.href=j.redirect;return;}current++;show();}catch(e){toast('error',e.message)}};back.onclick=()=>{current--;show()};
document.getElementById('username').addEventListener('input',async e=>{if(e.target.value.length<3)return;let r=await fetch('{{ route('profile.wizard.username.check') }}?username='+encodeURIComponent(e.target.value),{headers:{'Accept':'application/json'}}),j=await r.json();document.getElementById('usernameMsg').textContent=j.message;document.getElementById('usernameMsg').style.color=j.valid?'#4ade80':'#ff6b6b';});
document.getElementById('avatar').onchange=e=>{let f=e.target.files[0];if(!f)return;let img=new Image();img.onload=()=>{let c=document.getElementById('avatarCanvas'),x=c.getContext('2d'),s=Math.min(img.width,img.height),sx=(img.width-s)/2,sy=(img.height-s)/2;x.clearRect(0,0,400,400);x.drawImage(img,sx,sy,s,s,0,0,400,400);c.toBlob(blob=>cropped=blob,'image/jpeg',.9);document.getElementById('avatarPreview').src=c.toDataURL('image/jpeg');document.getElementById('avatarPreview').style.display='block'};img.src=URL.createObjectURL(f)};
show();})();
</script>
@endsection
